<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserStorageProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/** Independent desktop credentials; never modifies the EC login password or storage layout. */
class NativeWebDiskService
{
    private $drive;

    public function __construct(UserDriveService $drive)
    {
        $this->drive = $drive;
    }

    public static function normalizeUsername(string $username): string
    {
        return strtolower(trim($username));
    }

    public static function validUsername(string $username): bool
    {
        return preg_match('/\A[a-z0-9][a-z0-9._-]{2,63}\z/D', $username) === 1;
    }

    public static function passwordRules(): array
    {
        // ASCII avoids platform-specific Basic auth encoding and bcrypt's 72-byte limit.
        return ['nullable', 'string', 'min:12', 'max:72', 'regex:/\A[\x20-\x7e]+\z/D'];
    }

    private function password(?string $password): string
    {
        if ($password === null || $password === '') {
            return Str::random(32) . '!9aA';
        }
        if (strlen($password) < 12 || strlen($password) > 72 || !preg_match('/\A[\x20-\x7e]+\z/D', $password)) {
            throw new RuntimeException('Use a Web Disk password of 12 to 72 printable ASCII characters.');
        }
        return $password;
    }

    public function provision(User $user, string $username, ?string $password, string $access): array
    {
        if (!$user->active) {
            throw new RuntimeException('Activate the EC user before creating a Web Disk account.');
        }
        $username = self::normalizeUsername($username);
        if (!self::validUsername($username)) {
            throw new RuntimeException('Use a Web Disk username of 3 to 64 letters, numbers, dots, underscores or hyphens.');
        }
        if (!in_array($access, ['read_only', 'read_write'], true)) {
            throw new RuntimeException('Invalid Web Disk access mode.');
        }
        $password = $this->password($password);
        return DB::transaction(function () use ($user, $username, $password, $access) {
            $profile = $this->drive->profile($user);
            $profile = UserStorageProfile::whereKey($profile->id)->lockForUpdate()->firstOrFail();
            if ($profile->status !== 'enabled') {
                throw new RuntimeException('Enable the user’s storage profile before creating a Web Disk account.');
            }
            if ($profile->hasNativeWebDiskAccount()) {
                throw new RuntimeException('A Web Disk account already exists. Reset its password instead.');
            }
            if (UserStorageProfile::where('web_disk_login_key', $username)->where('id', '<>', $profile->id)->exists()) {
                throw new RuntimeException('This Web Disk username is already in use.');
            }

            // Enforce the same missing-volume, legacy-path and indexed-data checks
            // as the browser. Do not accept any directory from the form.
            $this->drive->initializePersonalFolder($user);
            $profile->refresh();
            $profile->update([
                'web_disk_enabled' => true,
                'web_disk_username' => $username,
                'web_disk_login_key' => $username,
                'web_disk_password_hash' => Hash::make($password),
                'web_disk_access' => $access,
                'web_disk_created_at' => now(),
                'web_disk_last_connected_at' => null,
                'last_error' => null,
            ]);
            return ['profile' => $profile, 'password' => $password];
        });
    }

    public function reset(User $user, ?string $password): array
    {
        $password = $this->password($password);
        return DB::transaction(function () use ($user, $password) {
            $profile = UserStorageProfile::where('user_id', $user->id)->lockForUpdate()->first();
            if (!$profile || !$profile->hasNativeWebDiskAccount()) {
                throw new RuntimeException('Create a Web Disk account before resetting its password.');
            }
            $profile->update(['web_disk_password_hash' => Hash::make($password), 'web_disk_last_connected_at' => null]);
            return ['profile' => $profile, 'password' => $password];
        });
    }

    public function revoke(User $user): void
    {
        DB::transaction(function () use ($user) {
            $profile = UserStorageProfile::where('user_id', $user->id)->lockForUpdate()->first();
            if (!$profile || !$profile->hasNativeWebDiskAccount()) {
                throw new RuntimeException('No active native Web Disk account exists.');
            }
            // Retain the username reservation, usage, directory and website status.
            $profile->update(['web_disk_enabled' => false, 'web_disk_password_hash' => null]);
        });
    }

    /** Returns only an authenticated account; the middleware checks EC status and permissions. */
    public function authenticate(?string $username, ?string $password): ?UserStorageProfile
    {
        if ($username === null || $password === null || strlen($password) < 12 || strlen($password) > 72
            || !preg_match('/\A[\x20-\x7e]+\z/D', $password)) {
            return null;
        }
        $username = self::normalizeUsername($username);
        if (!self::validUsername($username)) {
            return null;
        }
        $profile = UserStorageProfile::where('web_disk_login_key', $username)->first();
        if (!$profile || !$profile->hasNativeWebDiskAccount() || !Hash::check($password, $profile->web_disk_password_hash)) {
            return null;
        }
        return $profile;
    }

    public function recordConnection(UserStorageProfile $profile): void
    {
        // File Explorer issues many requests. Update at most once per five minutes
        // and never update a revoked or rotated credential from a stale request.
        UserStorageProfile::whereKey($profile->id)
            ->where('web_disk_enabled', true)
            ->where('web_disk_password_hash', $profile->web_disk_password_hash)
            ->where('status', 'enabled')
            ->where(function ($query) {
                $query->whereNull('web_disk_last_connected_at')
                    ->orWhere('web_disk_last_connected_at', '<=', now()->subMinutes(5));
            })->update(['web_disk_last_connected_at' => now()]);
    }
}
