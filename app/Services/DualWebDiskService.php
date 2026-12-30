<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserStorageProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Throwable;

/**
 * Native credentials remain authoritative for /dav. External account operations
 * are independent, tracked durably, and never roll back the native password/file tree.
 */
class DualWebDiskService
{
    private $native;
    private $remote;
    private $drive;

    public function __construct(NativeWebDiskService $native, EncorediskService $remote, UserDriveService $drive)
    {
        $this->native = $native;
        $this->remote = $remote;
        $this->drive = $drive;
    }

    private function requested(): bool
    {
        return $this->remote->selected() && (bool) config('user_storage.encoredisk.enabled');
    }

    public function provision(User $user, string $username, ?string $password, string $access): array
    {
        return $this->locked($user, function () use ($user, $username, $password, $access) {
            return $this->provisionLocked($user, $username, $password, $access);
        });
    }

    private function locked(User $user, callable $operation): array
    {
        // Existing native-only deployments must not depend on the external provider.
        if (!$this->requested() && !UserStorageProfile::where('user_id', $user->id)->whereNotNull('encoredisk_account')->exists()) {
            return $operation();
        }
        // Serialize admin operations across the native commit and remote API calls.
        return Cache::lock('encoredisk:' . hash('sha256', DB::connection()->getDatabaseName() . ':' . $user->id), 900)
            ->block(5, $operation);
    }

    private function provisionLocked(User $user, string $username, ?string $password, string $access): array
    {
        $profile = $this->drive->profile($user);
        if ($profile->hasManagedEncorediskAccount()) {
            throw new RuntimeException('Resolve the existing Encoredisk account before creating a new Web Disk login.');
        }
        if ($this->requested()) {
            $this->remote->assertReady();
        }
        $result = $this->native->provision($user, $username, $password, $access);
        if ($this->requested()) {
            $result = $this->provisionRemote($user, $result);
        }
        return $result;
    }

    public function reset(User $user, ?string $password): array
    {
        return $this->locked($user, function () use ($user, $password) {
            return $this->resetLocked($user, $password);
        });
    }

    private function resetLocked(User $user, ?string $password): array
    {
        $profile = $this->drive->profile($user);
        if (!$user->active || $profile->status !== 'enabled') {
            throw new RuntimeException('Enable the EC user and storage profile before resetting desktop credentials.');
        }
        if ($profile->hasManagedEncorediskAccount()) {
            $this->assertBinding($profile);
            if (!in_array($profile->encoredisk_state, ['active', 'password_error', 'password_pending', 'permission_error', 'permission_pending'], true)) {
                throw new RuntimeException('Resolve or revoke the existing Encoredisk account before resetting the password.');
            }
        } elseif ($this->requested()) {
            $this->remote->assertReady();
        }
        $result = $this->native->reset($user, $password);
        if (!$profile->hasManagedEncorediskAccount()) {
            return $this->requested() ? $this->provisionRemote($user, $result) : $result;
        }
        $result['profile'] = $result['profile']->fresh();
        return $this->operate($result, 'password_pending', 'password_error', function ($record) use ($result, $user) {
            $this->assertBinding($record);
            $home = $this->personalHome($user, $record);
            $this->assertStoredHome($record, $home);
            $remote = $this->remote->findAccount($record->encoredisk_account);
            if (!$remote) {
                throw new RuntimeException('Encoredisk account is missing. Revoke the saved binding before recreating it.');
            }
            $this->remote->assertAccount($remote, $home);
            $access = $this->remote->usableAccess($record->web_disk_access);
            $this->remote->setPermissions($record->encoredisk_account, $access);
            $this->remote->setPassword($record->encoredisk_account, $result['password']);
            $this->confirm($record, $home, $access, $result['password']);
            $record->update(['encoredisk_access' => $access]);
        });
    }

    private function provisionRemote(User $user, array $result): array
    {
        $profile = $result['profile']->fresh();
        try {
            $this->remote->assertReady();
            $home = $this->personalHome($user, $profile);
            $account = $this->remote->accountName($profile->web_disk_login_key);
            $access = $this->remote->usableAccess($profile->web_disk_access);
            // Do not overwrite/adopt pre-existing Webuzo logins.
            if ($this->remote->findAccount($account) !== null) {
                throw new RuntimeException('This Encoredisk username already exists. Choose a different native login or resolve the existing account manually.');
            }
            DB::transaction(function () use ($profile, $account, $home, $access) {
                $record = UserStorageProfile::whereKey($profile->id)->lockForUpdate()->firstOrFail();
                if ($record->hasManagedEncorediskAccount() || !$record->hasNativeWebDiskAccount()
                    || $record->status !== 'enabled' || $record->web_disk_password_hash !== $profile->web_disk_password_hash) {
                    throw new RuntimeException('Web Disk account changed. Reload the storage page.');
                }
                $record->update([
                    'encoredisk_account' => $account,
                    'encoredisk_fingerprint' => $this->remote->fingerprint(),
                    'encoredisk_home' => $home,
                    'encoredisk_access' => $access,
                    'encoredisk_state' => 'create_pending',
                    'encoredisk_synced_at' => null,
                    'encoredisk_error' => null,
                ]);
            });
        } catch (Throwable $exception) {
            // Nothing was sent to create an account. Native creation succeeded.
            $result['profile'] = $profile->fresh();
            $result['remote_warning'] = 'Native Web Disk is ready. Encoredisk provisioning could not start; check the configuration, directory and username. Reset the desktop password to retry.';
            $result['profile']->update(['encoredisk_error' => $result['remote_warning']]);
            return $result;
        }
        $result['profile'] = $profile->fresh();
        return $this->operate($result, 'create_pending', 'create_error', function ($record) use ($home, $access, $result, $user) {
            $this->assertBinding($record);
            if ($record->status !== 'enabled' || !$record->hasNativeWebDiskAccount()
                || $record->web_disk_password_hash !== $result['profile']->web_disk_password_hash) {
                throw new RuntimeException('The native Web Disk account changed during provisioning.');
            }
            $this->assertStoredHome($record, $this->personalHome($user, $record));
            if ($this->remote->findAccount($record->encoredisk_account) !== null) {
                throw new RuntimeException('An unexpected Encoredisk account appeared. Verify it manually.');
            }
            $this->remote->createAccount($record->web_disk_login_key, $result['password'], $home, $access);
            $this->confirm($record, $home, $access, $result['password']);
        });
    }

    /** Durable intent before the call; no blind retries after ambiguous responses. */
    private function operate(array $result, string $pending, string $failed, callable $operation): array
    {
        $profile = $result['profile'];
        $profile->update(['encoredisk_state' => $pending, 'encoredisk_error' => null]);
        return DB::transaction(function () use ($result, $profile, $pending, $failed, $operation) {
            $record = UserStorageProfile::whereKey($profile->id)->lockForUpdate()->firstOrFail();
            if ($record->encoredisk_state !== $pending
                || $record->encoredisk_account !== $profile->encoredisk_account) {
                throw new RuntimeException('Another Encoredisk operation changed the account. Reload the storage page.');
            }
            try {
                $operation($record);
                $record->update(['encoredisk_state' => 'active', 'encoredisk_synced_at' => now(), 'encoredisk_error' => null]);
                $result['remote_ready'] = true;
            } catch (Throwable $exception) {
                // Do not print raw exceptions, which may contain credentials.
                $message = $failed === 'create_error'
                    ? 'Encoredisk creation could not be verified. It may exist remotely; inspect/revoke it before retrying.'
                    : 'Encoredisk update could not be verified. The remote credentials or permissions may differ; review or revoke the account.';
                $record->update(['encoredisk_state' => $failed, 'encoredisk_error' => $message]);
                $result['remote_warning'] = $message;
            }
            $result['profile'] = $record->fresh();
            return $result;
        });
    }

    public function revoke(User $user): array
    {
        return $this->locked($user, function () use ($user) {
            return $this->revokeLocked($user);
        });
    }

    private function revokeLocked(User $user): array
    {
        $profile = $this->drive->profile($user);
        if ($profile->hasNativeWebDiskAccount()) {
            $this->native->revoke($user);
        } elseif (!$profile->hasManagedEncorediskAccount()) {
            throw new RuntimeException('No Web Disk account exists.');
        }
        return $this->revokeRemoteLocked($user);
    }

    /** Also used when the storage profile is suspended/disabled. */
    public function revokeRemote(User $user): array
    {
        return $this->locked($user, function () use ($user) {
            return $this->revokeRemoteLocked($user);
        });
    }

    private function revokeRemoteLocked(User $user): array
    {
        $profile = $this->drive->profile($user);
        if (!$profile->hasManagedEncorediskAccount()) {
            return ['profile' => $profile];
        }
        $profile->update(['encoredisk_state' => 'revoke_pending', 'encoredisk_error' => null]);
        return DB::transaction(function () use ($profile) {
            $record = UserStorageProfile::whereKey($profile->id)->lockForUpdate()->firstOrFail();
            if ($record->encoredisk_state !== 'revoke_pending' || $record->encoredisk_account !== $profile->encoredisk_account) {
                throw new RuntimeException('Another Encoredisk operation changed the account. Reload the storage page.');
            }
            try {
                $this->assertBinding($record);
                $remote = $this->remote->findAccount($record->encoredisk_account);
                if ($remote !== null) {
                    if (!$record->encoredisk_synced_at) {
                        throw new RuntimeException('Creation was never verified; inspect and remove the remote account manually before clearing this binding.');
                    }
                    // Only a matching binding created by this app may be removed.
                    $this->remote->assertAccount($remote, $record->encoredisk_home);
                    $this->remote->deleteAccount($record->encoredisk_account);
                    if ($this->remote->findAccount($record->encoredisk_account) !== null) {
                        throw new RuntimeException('Encoredisk account is still listed.');
                    }
                }
                $record->update(['encoredisk_account' => null, 'encoredisk_fingerprint' => null,
                    'encoredisk_home' => null, 'encoredisk_access' => null, 'encoredisk_state' => null,
                    'encoredisk_synced_at' => now(), 'encoredisk_error' => null]);
                return ['profile' => $record->fresh()];
            } catch (Throwable $exception) {
                $warning = 'Encoredisk revocation is unconfirmed. Direct port access may remain active; revoke the account on the server or retry here immediately.';
                $record->update(['encoredisk_state' => 'revoke_error', 'encoredisk_error' => $warning]);
                return ['profile' => $record->fresh(), 'remote_warning' => $warning];
            }
        });
    }

    public function syncAccess(User $user): array
    {
        return $this->locked($user, function () use ($user) {
            return $this->syncAccessLocked($user);
        });
    }

    private function syncAccessLocked(User $user): array
    {
        $profile = $this->drive->profile($user);
        if (!$profile->hasManagedEncorediskAccount()) {
            return ['profile' => $profile];
        }
        if (!$user->active || $profile->status !== 'enabled' || !$profile->hasNativeWebDiskAccount()) {
            return $this->revokeRemoteLocked($user);
        }
        if (!in_array($profile->encoredisk_state, ['active', 'permission_error', 'permission_pending'], true)) {
            return ['profile' => $profile, 'remote_warning' => 'Encoredisk has an unresolved operation. Reset both passwords or revoke the external account before relying on its permissions.'];
        }
        if ($profile->encoredisk_state === 'active' && $profile->encoredisk_access === $this->remote->usableAccess($profile->web_disk_access)) {
            return ['profile' => $profile];
        }
        return $this->operate(['profile' => $profile], 'permission_pending', 'permission_error', function ($record) use ($user) {
            $this->assertBinding($record);
            $home = $this->personalHome($user, $record);
            $this->assertStoredHome($record, $home);
            $remote = $this->remote->findAccount($record->encoredisk_account);
            if (!$remote) throw new RuntimeException('Encoredisk account is missing.');
            $this->remote->assertAccount($remote, $home);
            $access = $this->remote->usableAccess($record->web_disk_access);
            $this->remote->setPermissions($record->encoredisk_account, $access);
            $this->confirm($record, $home, $access);
            $record->update(['encoredisk_access' => $access]);
        });
    }

    private function assertBinding(UserStorageProfile $profile): void
    {
        $this->remote->assertReady(false);
        if (!$profile->encoredisk_fingerprint || !hash_equals($profile->encoredisk_fingerprint, $this->remote->fingerprint())
            || !$profile->encoredisk_home || $profile->encoredisk_account !== $this->remote->accountName($profile->web_disk_login_key)) {
            throw new RuntimeException('Encoredisk provider identity or saved account binding changed. Restore the original configuration.');
        }
    }

    private function personalHome(User $user, UserStorageProfile $profile): string
    {
        if (StorageLayout::personalDirectory() === null) {
            throw new RuntimeException('Configure a named personal directory before enabling Encoredisk.');
        }
        StorageLayout::assertPersonalDirectory($profile->web_disk_directory, $user->id);
        $this->drive->root($user); // Existing native safety checks, including mount and symlinks.
        $root = rtrim(str_replace('\\', '/', (string) config('user_storage.local_root_path')), '/');
        return $this->remote->homeDirectory($root . '/' . $profile->web_disk_directory);
    }

    private function assertStoredHome(UserStorageProfile $profile, string $home): void
    {
        if ($profile->encoredisk_home !== $home) {
            throw new RuntimeException('The Encoredisk directory changed. Revoke and recreate the account after relocation.');
        }
    }

    private function confirm(UserStorageProfile $profile, string $home, string $access, ?string $password = null): void
    {
        $account = $this->remote->findAccount($profile->encoredisk_account);
        if ($account === null) throw new RuntimeException('Encoredisk account is missing after the operation.');
        $this->remote->assertAccount($account, $home, $access);
        if ($password !== null) {
            $this->remote->verifyLogin($profile->encoredisk_account, $password);
        }
    }
}
