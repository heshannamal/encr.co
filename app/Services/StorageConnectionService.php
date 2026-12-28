<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserStorageItem;
use App\Models\UserStorageProfile;
use App\Models\UserStorageSetting;
use RuntimeException;
use Throwable;

/**
 * Native filesystem diagnostics, executed by the same PHP process as the web app.
 * No user-supplied filesystem paths, credentials, directory listings or data scans.
 */
class StorageConnectionService
{
    public function check(User $user, bool $testWrite = false): array
    {
        $configured = (string) config('user_storage.local_root_path');
        $driver = (string) config('user_storage.driver');
        $windows = DIRECTORY_SEPARATOR === '\\';
        $platformMismatch = $windows
            ? (strpos($configured, '/') === 0 && strpos($configured, '//') !== 0)
            : (preg_match('/^[A-Za-z]:[\\\\\/]/', $configured) === 1 || strpos($configured, '\\\\') === 0);

        $checks = [];
        $root = null;
        $capacity = ['total' => null, 'free' => null, 'used' => null];
        $this->add($checks, 'native_driver', 'Native filesystem driver', $driver === 'native' ? 'pass' : 'fail',
            $driver === 'native' ? 'Native storage is selected.' : 'This diagnostic requires the native storage driver.');
        $this->add($checks, 'platform_path', 'Path matches PHP operating system', !$platformMismatch && $configured !== '' ? 'pass' : 'fail',
            $platformMismatch
                ? ($windows
                    ? 'PHP runs on Windows, but the configured path is a Linux path. Mount the remote storage and configure its Windows drive or UNC path.'
                    : 'PHP runs on Linux, but the configured path is a Windows path. Configure the mounted Linux directory.')
                : ($configured !== '' ? 'The configured path has a compatible format.' : 'Configure USER_STORAGE_LOCAL_ROOT_PATH.'));

        $canCheck = $driver === 'native' && !$platformMismatch && $configured !== '';
        if ($canCheck) {
            clearstatcache(true);
            $resolved = @realpath($configured);
            if ($resolved !== false && @is_dir($resolved)) {
                $root = $resolved;
            }
        }
        $this->add($checks, 'root_exists', 'Storage root exists', $root !== null ? 'pass' : 'fail',
            $root !== null ? 'PHP resolved the configured filesystem directory.' : 'PHP cannot resolve the storage root. Check the mount, network share, and filesystem permissions.');

        $readable = $root !== null && @is_readable($root);
        $directory = $readable ? @opendir($root) : false;
        $readable = is_resource($directory);
        if ($readable) {
            closedir($directory);
        }
        $writable = $root !== null && @is_writable($root);
        $this->add($checks, 'root_readable', 'Root directory readable', $root === null ? 'skipped' : ($readable ? 'pass' : 'fail'),
            $readable ? 'PHP successfully opened the directory.' : 'The root cannot be opened for reading.');
        $this->add($checks, 'root_writable', 'Root write permission', $root === null ? 'skipped' : ($writable ? 'pass' : 'fail'),
            $writable ? 'PHP reports write permission. Use the write test to verify actual file creation.' : 'PHP does not have write permission to the configured root.');

        if ($root !== null) {
            $total = @disk_total_space($root);
            $free = @disk_free_space($root);
            $capacity = [
                'total' => $total === false ? null : (int) $total,
                'free' => $free === false ? null : (int) $free,
                'used' => $total === false || $free === false ? null : (int) ($total - $free),
            ];
        }
        $hasCapacity = $capacity['total'] !== null && $capacity['free'] !== null;
        $this->add($checks, 'capacity', 'Filesystem capacity', $root === null ? 'skipped' : ($hasCapacity ? 'pass' : 'warning'),
            $hasCapacity ? 'The accessible filesystem reports capacity to PHP; verify it is the intended data volume.' : 'Capacity is unavailable. Some remote mounts do not expose capacity even when accessible.');

        $probe = $testWrite && $root !== null && $readable && $writable
            ? $this->probe($root) : ['state' => 'skipped', 'message' => $testWrite
                ? 'The write test requires an accessible, writable root.' : 'No files were written. Run the optional write test to verify create/read/delete.'];
        $this->add($checks, 'write_test', 'Actual file write/read/delete', $probe['state'], $probe['message']);

        $profile = UserStorageProfile::where('user_id', $user->id)->first();
        $settings = UserStorageSetting::first();
        $recommended = null;
        $legacy = false;
        $folderPath = $profile ? $profile->web_disk_directory : null;
        $sourceExists = null;
        $targetExists = null;
        $layoutError = null;
        try {
            $recommended = StorageLayout::defaultDirectory($user, $settings ? $settings->base_directory : config('user_storage.base_directory'));
            if ($driver === 'native' && $folderPath) {
                try {
                    StorageLayout::assertPersonalDirectory($folderPath, $user->id);
                    $recommended = $folderPath;
                } catch (RuntimeException $exception) {
                    $legacy = true;
                }
            }
            if ($root !== null) {
                if ($folderPath) {
                    $sourceExists = is_dir(StorageLayout::physicalDirectory($folderPath, $root));
                }
                $targetExists = is_dir(StorageLayout::physicalDirectory($recommended, $root));
            }
        } catch (RuntimeException $exception) {
            $layoutError = $exception->getMessage();
        }

        $personal = ['state' => 'unavailable', 'message' => 'The root must be accessible before provisioning.', 'directory' => $folderPath ?: $recommended, 'can_create' => false];
        if ($driver === 'native' && $root !== null && !$layoutError) {
            try {
                $personal = app(UserDriveService::class)->personalFolderStatus($user);
            } catch (RuntimeException $exception) {
                $personal['message'] = $exception->getMessage();
            }
        }
        $this->add($checks, 'personal_mapping', 'Personal folder mapping', $layoutError || $legacy ? 'fail' : 'pass',
            $layoutError ?: ($legacy ? 'The saved personal folder uses the previous layout. Relocate the verified data before creating or scanning a replacement.' : 'The saved or proposed folder matches the configured layout.'));
        $this->add($checks, 'personal_folder', 'Personal folder', $personal['state'] === 'ready' ? 'pass' : ($personal['can_create'] ? 'warning' : 'fail'),
            $personal['message']);

        $mediaState = 'skipped';
        $mediaMessage = 'Make the storage root accessible first.';
        if ($root !== null) {
            try {
                $mediaRoot = app(EncoreMediaService::class)->root();
                $mediaState = @is_readable($mediaRoot) ? 'pass' : 'fail';
                $mediaMessage = $mediaState === 'pass' ? 'Encore Media is accessible.' : 'PHP cannot read Encore Media.';
            } catch (RuntimeException $exception) {
                $mediaState = 'fail';
                $mediaMessage = $exception->getMessage();
            }
        }
        $this->add($checks, 'encore_media', 'Encore Media directory', $mediaState, $mediaMessage);

        $davEnabled = (bool) config('user_storage.dav.enabled');
        $davInstalled = class_exists(\Sabre\DAV\Server::class);
        $this->add($checks, 'webdav', 'WebDAV dependency', !$davEnabled ? 'skipped' : ($davInstalled ? 'pass' : 'fail'),
            !$davEnabled ? 'WebDAV is disabled.' : ($davInstalled ? 'SabreDAV is installed. This does not establish remote filesystem connectivity.' : 'Install the required SabreDAV Composer package.'));

        return [
            'filesystem_connected' => $root !== null && $readable,
            'mount_identity_verified' => false,
            'filesystem_writable' => $writable,
            'write_verified' => $testWrite ? $probe['state'] === 'pass' : null,
            'personal_folder_ready' => $personal['state'] === 'ready',
            'driver' => $driver,
            'php_os' => PHP_OS_FAMILY,
            'php_sapi' => PHP_SAPI,
            'configured_root' => $configured,
            'resolved_root' => $root,
            'checks' => $checks,
            'capacity_bytes' => $capacity,
            'personal_folder' => [
                'user_id' => (int) $user->id,
                'saved_directory' => $folderPath,
                'expected_directory' => $recommended,
                'saved_directory_exists' => $sourceExists,
                'expected_directory_exists' => $targetExists,
                'indexed_items' => UserStorageItem::where('owner_id', $user->id)->count(),
                'recorded_used_bytes' => $profile ? (int) $profile->used_bytes : 0,
                'needs_relocation' => $legacy,
                'state' => $personal['state'],
            ],
            'checked_at' => now()->toIso8601String(),
        ];
    }

    private function add(array &$checks, string $key, string $label, string $state, string $message): void
    {
        $checks[] = compact('key', 'label', 'state', 'message');
    }

    /** Only touches a new random hidden file in the verified configured root. */
    private function probe(string $root): array
    {
        $path = rtrim($root, '/\\') . DIRECTORY_SEPARATOR . '.encore-connection-' . bin2hex(random_bytes(16));
        $handle = @fopen($path, 'x+b');
        if ($handle === false) {
            return ['state' => 'fail', 'message' => 'PHP could not create an exclusive temporary test file in the storage root.'];
        }

        $ok = false;
        try {
            $payload = bin2hex(random_bytes(32));
            $ok = @fwrite($handle, $payload) === strlen($payload)
                && @fflush($handle)
                && @rewind($handle)
                && @stream_get_contents($handle) === $payload;
        } catch (Throwable $exception) {
            $ok = false;
        } finally {
            fclose($handle);
            $deleted = @unlink($path);
        }

        if (!$deleted) {
            return ['state' => 'fail', 'message' => 'The temporary connection-test file could not be removed: ' . basename($path) . '. Check delete permissions.'];
        }
        return $ok
            ? ['state' => 'pass', 'message' => 'PHP created, read back, and removed its temporary test file.']
            : ['state' => 'fail', 'message' => 'The test file was removed, but writing or reading its contents failed.'];
    }
}
