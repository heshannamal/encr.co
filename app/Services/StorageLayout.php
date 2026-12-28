<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserStorageProfile;
use App\Models\UserStorageSetting;
use Illuminate\Support\Str;
use RuntimeException;

/** Native storage layout; persisted personal paths are never silently reassigned. */
class StorageLayout
{
    public static function personalDirectory()
    {
        if (config('user_storage.driver') !== 'native') {
            return null;
        }

        $directory = trim((string) config('user_storage.personal_directory'));
        if ($directory === '') {
            return null;
        }
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,79}$/D', $directory)) {
            throw new RuntimeException('USER_STORAGE_PERSONAL_DIRECTORY must be a single folder name.');
        }

        return $directory;
    }

    public static function defaultDirectory(User $user, $legacyBase)
    {
        $directory = self::personalDirectory();
        if ($directory === null) {
            return $legacyBase . '/users/user-' . $user->id;
        }

        $firstName = trim((string) ($user->getAttribute('first_name') ?: $user->name));
        $parts = preg_split('/\s+/u', $firstName, 2);
        $firstName = $parts[0] ?? '';
        $name = trim(preg_replace('/[^A-Za-z0-9_-]+/', '-', Str::ascii($firstName)), '-_');
        $name = substr($name ?: 'user', 0, 64);

        return $directory . '/' . $name . '-' . (int) $user->id;
    }

    public static function assertPersonalDirectory($relative, $userId)
    {
        $directory = self::personalDirectory();
        if ($directory !== null && !preg_match(
            '/^' . preg_quote($directory, '/') . '\/[A-Za-z0-9][A-Za-z0-9_-]{0,63}-' . (int) $userId . '$/D',
            (string) $relative
        )) {
            throw new RuntimeException('This legacy personal storage path needs relocation. Run storage:relocate-personal for user ' . (int) $userId . ' before opening or scanning it.');
        }
    }

    public static function sharesStorageRoot()
    {
        return config('user_storage.driver') === 'native'
            && trim((string) config('user_storage.encore_media_directory')) === '.';
    }

    /** Existing private roots are reserved too, including before relocation. */
    public static function privateTopLevels()
    {
        $settings = UserStorageSetting::first();
        $directories = [self::personalDirectory(), config('user_storage.base_directory'), $settings ? $settings->base_directory : null];
        foreach (UserStorageProfile::pluck('web_disk_directory') as $directory) {
            $directories[] = $directory;
        }

        $reserved = [];
        foreach ($directories as $directory) {
            $segment = explode('/', trim(str_replace('\\', '/', (string) $directory), '/'))[0];
            if ($segment !== '' && $segment !== '.' && $segment !== '..') {
                $reserved[] = strtolower($segment);
            }
        }
        return array_values(array_unique($reserved));
    }

    /** Validate a relative location without creating a missing mount or following links. */
    public static function physicalDirectory($relative, $localRoot = null)
    {
        $base = realpath($localRoot ?: config('user_storage.local_root_path'));
        if ($base === false || !is_dir($base)) {
            throw new RuntimeException('The configured storage root does not exist. Check the storage volume and USER_STORAGE_LOCAL_ROOT_PATH.');
        }

        $candidate = $base;
        foreach (explode('/', (string) $relative) as $part) {
            if ($part === '' || $part === '.' || $part === '..' || strpos($part, "\\") !== false || strpos($part, ":") !== false || strpos($part, "\0") !== false) {
                throw new RuntimeException('Invalid personal storage directory.');
            }
            $candidate .= DIRECTORY_SEPARATOR . $part;
            if (is_link($candidate)) {
                throw new RuntimeException('Personal storage may not use symbolic links.');
            }
        }

        return $candidate;
    }
}
