<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserStorageProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Throwable;

/** Manages only accounts provisioned by Webuzo; EC website authentication is independent. */
class EncorediskAccountService
{
    private $remote;
    private $drive;

    public function __construct(EncorediskService $remote, UserDriveService $drive)
    {
        $this->remote = $remote;
        $this->drive = $drive;
    }

    public static function passwordRules(): array
    {
        return ['nullable', 'string', 'min:12', 'max:72', 'regex:/\A[\x20-\x7e]+\z/D'];
    }

    private function password(?string $password): string
    {
        if ($password === null || $password === '') {
            return \Illuminate\Support\Str::random(32) . '!9aA';
        }
        if (strlen($password) < 12 || strlen($password) > 72 || !preg_match('/\A[\x20-\x7e]+\z/D', $password)) {
            throw new RuntimeException('Use a Web Disk password of 12 to 72 printable ASCII characters.');
        }
        return $password;
    }

    private function locked(User $user, callable $operation): array
    {
        return Cache::lock('encoredisk:' . hash('sha256', DB::connection()->getDatabaseName() . ':' . $user->id), 900)
            ->block(5, $operation);
    }

    public function provision(User $user, string $username, ?string $password, string $access): array
    {
        // Never create a local credential or even initialize a directory on a disabled provider.
        $this->remote->assertReady();
        $username = strtolower(trim($username));
        if (!preg_match('/\A[a-z0-9][a-z0-9._-]{2,63}\z/D', $username)
            || !in_array($access, ['read_only', 'read_write'], true)) {
            throw new RuntimeException('Invalid Web Disk username or access mode.');
        }
        $password = $this->password($password);
        return $this->locked($user, function () use ($user, $username, $password, $access) {
            $profile = $this->drive->profile($user);
            if (!$user->active || $profile->status !== 'enabled') {
                throw new RuntimeException('Enable the EC user and storage profile before creating a Web Disk account.');
            }
            if ($profile->hasManagedEncorediskAccount()) {
                throw new RuntimeException('Resolve or revoke the existing Webuzo account before creating a new login.');
            }
            $this->drive->initializePersonalFolder($user);
            $profile->refresh();
            $home = $this->personalHome($user, $profile);
            $account = $this->remote->accountName($username);
            $remoteAccess = $this->remote->usableAccess($access);
            if ($this->remote->findAccount($account) !== null) {
                throw new RuntimeException('This Webuzo username already exists. Choose a different login; existing accounts are not overwritten.');
            }
            DB::transaction(function () use ($profile, $username, $account, $home, $access, $remoteAccess) {
                $record = UserStorageProfile::whereKey($profile->id)->lockForUpdate()->firstOrFail();
                if ($record->hasManagedEncorediskAccount() || $record->status !== 'enabled') {
                    throw new RuntimeException('Web Disk account changed. Reload the storage page.');
                }
                $record->update([
                    'web_disk_enabled' => false,
                    'web_disk_username' => $username,
                    'web_disk_access' => $access,
                    'encoredisk_account' => $account,
                    'encoredisk_fingerprint' => $this->remote->fingerprint(),
                    'encoredisk_home' => $home,
                    'encoredisk_access' => $remoteAccess,
                    'encoredisk_state' => 'create_pending',
                    'encoredisk_synced_at' => null,
                    'encoredisk_error' => null,
                ]);
            });
            return $this->operate(['profile' => $profile->fresh(), 'password' => $password], 'create_pending', 'create_error',
                function ($record) use ($user, $username, $password, $home, $remoteAccess) {
                    $this->assertBinding($record);
                    if ($record->status !== 'enabled' || !User::whereKey($user->id)->where('active', true)->exists()) {
                        throw new RuntimeException('Storage account was disabled during provisioning.');
                    }
                    $this->assertStoredHome($record, $this->personalHome($user, $record));
                    if ($this->remote->findAccount($record->encoredisk_account) !== null) {
                        throw new RuntimeException('An unexpected Webuzo account appeared. Verify it manually.');
                    }
                    $this->remote->createAccount($username, $password, $home, $remoteAccess);
                    $this->confirm($record, $home, $remoteAccess, $password);
                });
        });
    }

    public function reset(User $user, ?string $password): array
    {
        $this->remote->assertReady();
        $password = $this->password($password);
        return $this->locked($user, function () use ($user, $password) {
            $profile = $this->drive->profile($user);
            if (!$user->active || $profile->status !== 'enabled' || !$profile->hasManagedEncorediskAccount()) {
                throw new RuntimeException('An enabled EC user and a managed Webuzo account are required.');
            }
            $this->assertBinding($profile);
            if (!$profile->encoredisk_synced_at || !in_array($profile->encoredisk_state, ['active', 'password_error', 'password_pending', 'permission_error', 'permission_pending'], true)) {
                throw new RuntimeException('Resolve or revoke the existing Webuzo account before resetting the password.');
            }
            return $this->operate(['profile' => $profile, 'password' => $password], 'password_pending', 'password_error',
                function ($record) use ($user, $password) {
                    $this->assertBinding($record);
                    $home = $this->personalHome($user, $record);
                    $this->assertStoredHome($record, $home);
                    $account = $this->remote->findAccount($record->encoredisk_account);
                    if (!$account) {
                        throw new RuntimeException('Webuzo account is missing. Revoke its saved binding before recreating.');
                    }
                    $this->remote->assertAccount($account, $home);
                    $access = $this->remote->usableAccess($record->web_disk_access);
                    $this->remote->setPermissions($record->encoredisk_account, $access);
                    $this->remote->setPassword($record->encoredisk_account, $password);
                    $this->confirm($record, $home, $access, $password);
                    $record->update(['encoredisk_access' => $access]);
                });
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
                $record->update(['web_disk_enabled' => true, 'encoredisk_state' => 'active', 'encoredisk_synced_at' => now(), 'encoredisk_error' => null]);
                $result['remote_ready'] = true;
            } catch (Throwable $exception) {
                // Do not print raw exceptions, which may contain credentials.
                $message = $failed === 'create_error'
                    ? 'Encoredisk creation could not be verified. It may exist remotely; inspect/revoke it before retrying.'
                    : 'Encoredisk update could not be verified. The remote credentials or permissions may differ; review or revoke the account.';
                $record->update(['encoredisk_state' => $failed, 'encoredisk_error' => $message]);
                $result['remote_warning'] = $message;
                unset($result['password']);
            }
            $result['profile'] = $record->fresh();
            return $result;
        });
    }

    public function revoke(User $user): array
    {
        return $this->locked($user, function () use ($user) {
            if (!$this->drive->profile($user)->hasManagedEncorediskAccount()) {
                throw new RuntimeException('No managed Webuzo account exists.');
            }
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
                $record->update(['web_disk_enabled' => false, 'encoredisk_account' => null, 'encoredisk_fingerprint' => null,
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
        if (!UserStorageProfile::where('user_id', $user->id)->whereNotNull('encoredisk_account')->exists()) {
            return ['profile' => $this->drive->profile($user)];
        }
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
        if (!$user->active || $profile->status !== 'enabled' || in_array($profile->encoredisk_state, ['revoke_pending', 'revoke_error'], true)) {
            return $this->revokeRemoteLocked($user);
        }
        if (!in_array($profile->encoredisk_state, ['active', 'permission_error', 'permission_pending'], true)) {
            return ['profile' => $profile, 'remote_warning' => 'Encoredisk has an unresolved operation. Reset the Webuzo password or revoke the external account before relying on its permissions.'];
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
            || !$profile->encoredisk_home || $profile->encoredisk_account !== $this->remote->accountName($profile->web_disk_username)) {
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
