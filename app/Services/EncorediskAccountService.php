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
            return 'Aa1!' . bin2hex(random_bytes(16));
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
        if (!preg_match('/\A[a-z0-9]{3,64}\z/D', $username)
            || !in_array($access, ['read_only', 'read_write'], true)) {
            throw new RuntimeException('Invalid Web Disk username or access mode.');
        }
        $password = $this->password($password);
        if (!$this->remote->isLinkableAccount($this->remote->accountName($username))) {
            throw new RuntimeException('Select a dedicated Web Disk username, not the hosting account.');
        }
        return $this->locked($user, function () use ($user, $username, $password, $access) {
            $profile = $this->drive->profile($user);
            if (!$user->active || $profile->status !== 'enabled') {
                throw new RuntimeException('Enable the EC user and storage profile before creating a Web Disk account.');
            }
            if ($profile->hasManagedEncorediskAccount()) {
                throw new RuntimeException('Resolve or revoke the existing Web Disk account before creating a new login.');
            }
            $this->drive->initializePersonalFolder($user);
            $profile->refresh();
            $home = $this->personalHome($user, $profile);
            $account = $this->remote->accountName($username);
            $remoteAccess = $this->remote->usableAccess($access);
            if ($this->remote->findAccount($account) !== null) {
                throw new RuntimeException('This Web Disk username already exists. Choose a different login; existing accounts are not overwritten.');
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
                        throw new RuntimeException('An unexpected Web Disk account appeared. Verify it manually.');
                    }
                    $this->remote->createAccount($username, $password, $home, $remoteAccess);
                    $this->confirm($record, $home, $remoteAccess, $password);
                });
        });
    }

    /**
     * Explicitly adopt an existing Webuzo account, or re-verify its current link.
     * Never create a remote account here, change a home, or reuse an old password.
     */
    public function linkExisting(User $user, string $account, ?string $password, string $access): array
    {
        $this->remote->assertReady(true, ['password', 'permissions']);
        if (!$this->remote->isLinkableAccount($account) || !in_array($access, ['read_only', 'read_write'], true)) {
            throw new RuntimeException('Select a manageable Web Disk account and a valid access mode.');
        }
        $account = $this->remote->accountName($account);
        $username = explode('@', $account, 2)[0];
        $password = $this->password($password);

        return $this->locked($user, function () use ($user, $account, $username, $password, $access) {
            $profile = $this->drive->profile($user);
            if (!$user->active || $profile->status !== 'enabled') {
                throw new RuntimeException('Enable the EC user and storage profile before linking.');
            }
            if ($profile->hasManagedEncorediskAccount()) {
                if ($profile->encoredisk_account !== $account) {
                    throw new RuntimeException('Unlink or revoke the user’s existing Web Disk account before linking another.');
                }
                $this->assertBinding($profile);
            }
            if (UserStorageProfile::where('encoredisk_account', $account)->where('id', '!=', $profile->id)->exists()) {
                throw new RuntimeException('This Web Disk account belongs to another EC user. Unlink it first.');
            }

            $this->drive->initializePersonalFolder($user);
            $profile->refresh();
            $home = $this->personalHome($user, $profile);
            if ($profile->hasManagedEncorediskAccount()) {
                $this->assertStoredHome($profile, $home);
            }

            $remote = $this->remote->findAccount($account);
            if ($remote === null) {
                throw new RuntimeException('The Web Disk account no longer exists.');
            }
            // The remote home must already be the target user’s personal directory.
            // Linking never transfers files, changes home or grants another user’s files.
            $this->remote->assertAccount($remote, $home);
            $remoteAccess = $this->remote->usableAccess($access);

            DB::transaction(function () use ($profile, $account, $username, $home, $access, $remoteAccess) {
                $record = UserStorageProfile::whereKey($profile->id)->lockForUpdate()->firstOrFail();
                if ($record->status !== 'enabled' || ($record->hasManagedEncorediskAccount() && $record->encoredisk_account !== $account)
                    || UserStorageProfile::where('encoredisk_account', $account)->where('id', '!=', $record->id)->exists()) {
                    throw new RuntimeException('The account binding changed. Refresh Web Disk Accounts.');
                }
                $record->update([
                    'web_disk_enabled' => false,
                    'web_disk_username' => $username,
                    'web_disk_access' => $access,
                    'encoredisk_account' => $account,
                    'encoredisk_fingerprint' => $this->remote->fingerprint(),
                    'encoredisk_home' => $home,
                    'encoredisk_access' => $remoteAccess,
                    'encoredisk_state' => 'link_pending',
                    'encoredisk_synced_at' => $record->hasManagedEncorediskAccount() ? $record->encoredisk_synced_at : null,
                    'encoredisk_error' => null,
                ]);
            });

            return $this->operate(['profile' => $profile->fresh(), 'password' => $password], 'link_pending', 'link_error',
                function ($record) use ($user, $account, $password, $home, $remoteAccess) {
                    $this->assertBinding($record);
                    if ($record->status !== 'enabled' || !User::whereKey($user->id)->where('active', true)->exists()) {
                        throw new RuntimeException('Storage was disabled during linking.');
                    }
                    $this->assertStoredHome($record, $this->personalHome($user, $record));
                    $remote = $this->remote->findAccount($account);
                    if (!$remote) throw new RuntimeException('The Web Disk account is missing.');
                    $this->remote->assertAccount($remote, $home);
                    $this->remote->setPassword($account, $password);
                    $this->remote->setPermissions($account, $remoteAccess);
                    $this->confirm($record, $home, $remoteAccess, $password);
                });
        });
    }

    /**
     * Keep the remote login and all files, but retire the previously issued
     * credential using a random undisclosed password before removing the binding.
     * Failure keeps the binding visible; sessions already open may need termination.
     */
    public function unlink(User $user, string $expectedAccount): array
    {
        $this->remote->assertReady(false, []);
        return $this->locked($user, function () use ($user, $expectedAccount) {
            $profile = $this->drive->profile($user);
            if (!$profile->hasManagedEncorediskAccount() || strcasecmp($profile->encoredisk_account, $expectedAccount) !== 0) {
                throw new RuntimeException('The linked Web Disk account changed. Refresh the account list.');
            }
            $this->assertBinding($profile);
            $expectedAccount = $profile->encoredisk_account;
            if (!$this->remote->isLinkableAccount($expectedAccount)) {
                throw new RuntimeException('This Web Disk account is not manageable by Encore Cloud.');
            }
            $profile->update(['web_disk_enabled' => false, 'encoredisk_state' => 'unlink_pending', 'encoredisk_error' => null]);

            return DB::transaction(function () use ($profile, $expectedAccount) {
                $record = UserStorageProfile::whereKey($profile->id)->lockForUpdate()->firstOrFail();
                if ($record->encoredisk_state !== 'unlink_pending' || $record->encoredisk_account !== $expectedAccount) {
                    throw new RuntimeException('Account binding changed. Refresh Web Disk Accounts.');
                }
                try {
                    $this->assertBinding($record);
                    $remote = $this->remote->findAccount($expectedAccount);
                    if ($remote !== null) {
                        // Do not rotate a different account that happens to reuse its name.
                        $this->remote->assertAccount($remote, $record->encoredisk_home);
                        $this->remote->assertReady(false, ['password', 'permissions']);
                        $retiredPassword = $this->password(null);
                        $this->remote->setPassword($expectedAccount, $retiredPassword);
                        $this->remote->setPermissions($expectedAccount, 'read_only');
                        $this->confirm($record, $record->encoredisk_home, 'read_only', $retiredPassword);
                    }
                    $record->update([
                        'web_disk_enabled' => false, 'encoredisk_account' => null, 'encoredisk_fingerprint' => null,
                        'encoredisk_home' => null, 'encoredisk_access' => null, 'encoredisk_state' => null,
                        'encoredisk_synced_at' => now(), 'encoredisk_error' => null,
                    ]);
                    return ['profile' => $record->fresh()];
                } catch (Throwable $exception) {
                    $warning = 'Web Disk unlink could not be verified. The binding was kept; review the remote account and retry.';
                    $record->update(['encoredisk_state' => 'unlink_error', 'encoredisk_error' => $warning]);
                    return ['profile' => $record->fresh(), 'remote_warning' => $warning];
                }
            });
        });
    }

    public function reset(User $user, ?string $password, ?string $expectedAccount = null): array
    {
        $this->remote->assertReady(true, ['password', 'permissions']);
        $password = $this->password($password);
        return $this->locked($user, function () use ($user, $password, $expectedAccount) {
            $profile = $this->drive->profile($user);
            if ($expectedAccount !== null && strcasecmp((string) $profile->encoredisk_account, $expectedAccount) !== 0) {
                throw new RuntimeException('The linked Web Disk account changed. Refresh the account list.');
            }
            if (!$user->active || $profile->status !== 'enabled' || !$profile->hasManagedEncorediskAccount()) {
                throw new RuntimeException('An enabled EC user and a managed Web Disk account are required.');
            }
            $this->assertBinding($profile);
            if (!$profile->encoredisk_synced_at || !in_array($profile->encoredisk_state, ['active', 'password_error', 'password_pending', 'permission_error', 'permission_pending'], true)) {
                throw new RuntimeException('Resolve or revoke the existing Web Disk account before resetting the password.');
            }
            return $this->operate(['profile' => $profile, 'password' => $password], 'password_pending', 'password_error',
                function ($record) use ($user, $password) {
                    $this->assertBinding($record);
                    $home = $this->personalHome($user, $record);
                    $this->assertStoredHome($record, $home);
                    $account = $this->remote->findAccount($record->encoredisk_account);
                    if (!$account) {
                        throw new RuntimeException('Web Disk account is missing. Revoke its saved binding before recreating.');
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
                throw new RuntimeException('Another Web Disk operation changed the account. Reload the storage page.');
            }
            try {
                $operation($record);
                $record->update(['web_disk_enabled' => true, 'encoredisk_state' => 'active', 'encoredisk_synced_at' => now(), 'encoredisk_error' => null]);
                $result['remote_ready'] = true;
            } catch (Throwable $exception) {
                // Do not print raw exceptions, which may contain credentials.

                \Illuminate\Support\Facades\Log::warning('EncoreDisk diagnostic', [
                    'exception_type' => get_class($exception),
                    'file' => basename($exception->getFile()),
                    'line' => $exception->getLine(),
                    'operation' => $failed,
                ]);

                $message = $failed === 'create_error'
                    ? 'Web Disk creation could not be verified. It may exist remotely; inspect/revoke it before retrying.'
                    : ($failed === 'link_error'
                        ? 'Web Disk linking could not be verified. The binding was kept; review the account or retry Relink.'
                        : 'Web Disk update could not be verified. The remote credentials or permissions may differ; review or revoke the account.');
                $record->update(['encoredisk_state' => $failed, 'encoredisk_error' => $message]);
                $result['remote_warning'] = $message;
                unset($result['password']);
            }
            $result['profile'] = $record->fresh();
            return $result;
        });
    }

    public function revoke(User $user, ?string $expectedAccount = null): array
    {
        return $this->locked($user, function () use ($user, $expectedAccount) {
            $profile = $this->drive->profile($user);
            if ($expectedAccount !== null && strcasecmp((string) $profile->encoredisk_account, $expectedAccount) !== 0) {
                throw new RuntimeException('The linked Web Disk account changed. Refresh the account list.');
            }
            if (!$profile->hasManagedEncorediskAccount()) {
                throw new RuntimeException('No managed Web Disk account exists.');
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
                throw new RuntimeException('Another Web Disk operation changed the account. Reload the storage page.');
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
                        throw new RuntimeException('Web Disk account is still listed.');
                    }
                }
                $record->update(['web_disk_enabled' => false, 'encoredisk_account' => null, 'encoredisk_fingerprint' => null,
                    'encoredisk_home' => null, 'encoredisk_access' => null, 'encoredisk_state' => null,
                    'encoredisk_synced_at' => now(), 'encoredisk_error' => null]);
                return ['profile' => $record->fresh()];
            } catch (Throwable $exception) {
                $warning = 'Web Disk revocation is unconfirmed. Direct port access may remain active; revoke the account on the server or retry here immediately.';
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
        // An explicit unlink must never be converted into automatic account deletion.
        if (in_array($profile->encoredisk_state, ['unlink_pending', 'unlink_error'], true)) {
            return ['profile' => $profile, 'remote_warning' => 'Web Disk unlink requires attention; retry or explicitly revoke the account.'];
        }
        if (!$user->active || $profile->status !== 'enabled' || in_array($profile->encoredisk_state, ['revoke_pending', 'revoke_error'], true)) {
            return $this->revokeRemoteLocked($user);
        }
        if (!in_array($profile->encoredisk_state, ['active', 'permission_error', 'permission_pending'], true)) {
            return ['profile' => $profile, 'remote_warning' => 'The Web Disk account has an unresolved operation. Reset the Web Disk password or revoke the external account before relying on its permissions.'];
        }
        if ($profile->encoredisk_state === 'active' && $profile->encoredisk_access === $this->remote->usableAccess($profile->web_disk_access)) {
            return ['profile' => $profile];
        }
        return $this->operate(['profile' => $profile], 'permission_pending', 'permission_error', function ($record) use ($user) {
            $this->assertBinding($record);
            $home = $this->personalHome($user, $record);
            $this->assertStoredHome($record, $home);
            $remote = $this->remote->findAccount($record->encoredisk_account);
            if (!$remote) throw new RuntimeException('Web Disk account is missing.');
            $this->remote->assertAccount($remote, $home);
            $access = $this->remote->usableAccess($record->web_disk_access);
            $this->remote->setPermissions($record->encoredisk_account, $access);
            $this->confirm($record, $home, $access);
            $record->update(['encoredisk_access' => $access]);
        });
    }

    private function assertBinding(UserStorageProfile $profile): void
    {
        $this->remote->assertReady(false, []);
        if (!$this->remote->isLinkableAccount((string) $profile->encoredisk_account)) {
            throw new RuntimeException('This Web Disk login is not a manageable dedicated account.');
        }
        if (!$profile->encoredisk_fingerprint || !hash_equals($profile->encoredisk_fingerprint, $this->remote->fingerprint())
            || !$profile->encoredisk_home || $profile->encoredisk_account !== $this->remote->accountName($profile->web_disk_username)) {
            throw new RuntimeException('Web Disk provider identity or saved account binding changed. Restore the original configuration.');
        }
    }

    private function personalHome(User $user, UserStorageProfile $profile): string
    {
        if (StorageLayout::personalDirectory() === null) {
            throw new RuntimeException('Configure a named personal directory before enabling Web Disk.');
        }
        StorageLayout::assertPersonalDirectory($profile->web_disk_directory, $user->id);
        $this->drive->root($user); // Existing native safety checks, including mount and symlinks.
        $root = rtrim(str_replace('\\', '/', (string) config('user_storage.local_root_path')), '/');
        return $this->remote->homeDirectory($root . '/' . $profile->web_disk_directory);
    }

    private function assertStoredHome(UserStorageProfile $profile, string $home): void
    {
        if (!$this->remote->homesMatch((string) $profile->encoredisk_home, $home)) {
            throw new RuntimeException('The Web Disk directory changed. Revoke and recreate the account after relocation.');
        }
    }

    private function confirm(UserStorageProfile $profile, string $home, string $access, ?string $password = null): void
    {
        $account = $this->remote->findAccount($profile->encoredisk_account);
        if ($account === null) throw new RuntimeException('Web Disk account is missing after the operation.');
        $this->remote->assertAccount($account, $home, $access);
        if ($password !== null) {
            $this->remote->verifyLogin($profile->encoredisk_account, $password);
        }
    }
}
