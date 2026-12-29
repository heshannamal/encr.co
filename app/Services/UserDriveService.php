<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserStorageActivity;
use App\Models\UserStorageItem;
use App\Models\UserStorageProfile;
use App\Models\UserStorageSetting;
use App\Models\UserStorageShare;
use App\Models\UserStorageUpload;
use App\Models\UserStorageVersion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class UserDriveService
{
    const INTERNAL_DIRECTORIES = ['.uploads', '.versions', '.trash'];

    public function profile(User $user)
    {
        $settings = UserStorageSetting::firstOrCreate(['id' => 1], [
            'default_quota_bytes' => config('user_storage.default_quota_bytes'),
            'max_upload_bytes' => config('user_storage.max_upload_bytes'),
            'blocked_extensions' => 'exe,bat,cmd,com,msi,ps1,sh',
            'trash_retention_days' => 30,
            'default_share_expiry_days' => 30,
            'warning_threshold_one' => 80,
            'warning_threshold_two' => 90,
            'warning_threshold_three' => 100,
            'allow_external_sharing' => false,
            'allow_public_links' => false,
            'versioning_enabled' => true,
            'base_directory' => config('user_storage.base_directory'),
        ]);

        return UserStorageProfile::firstOrCreate(['user_id' => $user->id], [
            'quota_bytes' => $settings->default_quota_bytes,
            'used_bytes' => 0,
            'status' => 'enabled',
            'web_disk_enabled' => false,
            'web_disk_username' => 'ecuser' . $user->id,
            'web_disk_directory' => StorageLayout::defaultDirectory($user, $settings->base_directory),
            'web_disk_access' => 'read_write',
        ]);
    }

    public function root(User $user)
    {
        $profile = $this->profile($user);

        if ($profile->status !== 'enabled') {
            throw new RuntimeException('Your Encore Cloud storage account is not enabled.');
        }

        $localRoot = config('user_storage.local_root_path');
        if (!$localRoot) {
            $localRoot = storage_path('app');
        }

        $relativeRoot = $profile->web_disk_directory;
        if (!$relativeRoot) {
            $relativeRoot = StorageLayout::defaultDirectory($user, config('user_storage.base_directory'));
        }

        $root = rtrim($localRoot, '/\\') . DIRECTORY_SEPARATOR
            . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, trim($relativeRoot, '/\\'));

        if (config('user_storage.driver') === 'native') {
            $root = $this->nativePersonalRoot($localRoot, $relativeRoot, $user->id);
        }

        if (config('user_storage.driver') === 'native' && StorageLayout::personalDirectory() !== null
            && !is_dir($root) && UserStorageItem::where('owner_id', $user->id)->exists()) {
            throw new RuntimeException('The saved personal directory is missing. Restore or relocate it before syncing.');
        }

        if (!is_dir($root) && !@mkdir($root, 0750, true) && !is_dir($root)) {
            throw new RuntimeException('Unable to create the user storage directory.');
        }

        if (config('user_storage.driver') === 'native' && !is_writable($root)) {
            throw new RuntimeException('The user storage directory is not writable by PHP.');
        }

        foreach (self::INTERNAL_DIRECTORIES as $directory) {
            $internalPath = $root . DIRECTORY_SEPARATOR . $directory;
            if (!is_dir($internalPath)) {
                @mkdir($internalPath, 0750, true);
            }
            if (config('user_storage.driver') === 'native' && (!is_dir($internalPath) || !is_writable($internalPath))) {
                throw new RuntimeException('The user storage directory is not writable by PHP.');
            }
        }

        return $root;
    }

    /**
     * Read-only native personal folder inspection for the admin screen.
     * Never creates profiles, directories, or indexes.
     */
    public function personalFolderStatus(User $user)
    {
        $profile = UserStorageProfile::where('user_id', $user->id)->first();
        $settings = UserStorageSetting::first();
        $expectedDirectory = StorageLayout::defaultDirectory($user, $settings ? $settings->base_directory : config('user_storage.base_directory'));
        $relative = $profile && $profile->web_disk_directory ? $profile->web_disk_directory : $expectedDirectory;
        if ($profile && $profile->web_disk_directory) {
            try {
                StorageLayout::assertPersonalDirectory($relative, $user->id);
                $expectedDirectory = $relative; // A valid saved name stays stable after profile name changes.
            } catch (RuntimeException $exception) {
                // Display the recommended destination separately for a legacy profile.
            }
        }

        $result = [
            'directory' => $relative,
            'expected_directory' => $expectedDirectory,
            'state' => 'unavailable',
            'message' => '',
            'can_create' => false,
        ];

        if (config('user_storage.driver') !== 'native') {
            return array_replace($result, ['message' => 'Native storage is not enabled.']);
        }
        if ($profile && $profile->status !== 'enabled') {
            return array_replace($result, ['state' => 'disabled', 'message' => 'Your storage account is disabled or suspended.']);
        }

        try {
            $path = $this->nativePersonalRoot(config('user_storage.local_root_path'), $relative, $user->id);

            if (!is_dir($path)) {
                if (file_exists($path)) {
                    throw new RuntimeException('The personal folder path is occupied by a file.');
                }
                if (StorageLayout::personalDirectory() !== null && UserStorageItem::where('owner_id', $user->id)->exists()) {
                    throw new RuntimeException('The saved personal directory is missing. Restore or relocate it before creating a folder.');
                }

                $parent = dirname($path);
                while (!file_exists($parent) && dirname($parent) !== $parent) {
                    $parent = dirname($parent);
                }
                if (!is_dir($parent) || !is_writable($parent)) {
                    throw new RuntimeException('PHP cannot create a folder in the configured storage directory.');
                }

                return array_replace($result, [
                    'state' => 'not_created',
                    'message' => 'Your personal folder has not been created yet.',
                    'can_create' => true,
                ]);
            }

            if (!is_readable($path) || !is_writable($path)) {
                throw new RuntimeException('PHP cannot read and write your personal folder.');
            }

            $ready = (bool) $profile && (bool) $profile->web_disk_directory;
            foreach (self::INTERNAL_DIRECTORIES as $directory) {
                $internal = $path . DIRECTORY_SEPARATOR . $directory;
                if (file_exists($internal) && (!is_dir($internal) || !is_writable($internal))) {
                    throw new RuntimeException('An internal personal storage directory is not writable.');
                }
                if (!is_dir($internal)) {
                    $ready = false;
                }
            }

            return array_replace($result, [
                'state' => $ready ? 'ready' : 'not_initialized',
                'message' => $ready ? 'Your personal folder is ready.' : 'Your existing folder can be initialized without replacing its files.',
                'can_create' => !$ready,
            ]);
        } catch (RuntimeException $exception) {
            return array_replace($result, ['message' => $exception->getMessage()]);
        }
    }

    /**
     * Provision on entry to Encore Cloud, without changing disabled accounts or
     * interrupting unrelated application access if the storage volume is offline.
     * A null result means native storage is ready or this is a legacy deployment.
     */
    public function ensurePersonalFolderOnAccess(User $user): ?string
    {
        if (config('user_storage.driver') !== 'native') {
            return null;
        }

        try {
            $status = $this->personalFolderStatus($user);
            if ($status['state'] === 'ready') {
                return null;
            }
            if (!$status['can_create']) {
                return $status['message'];
            }

            $this->initializePersonalFolder($user);
            return null;
        } catch (\Throwable $exception) {
            report($exception);
            return 'Unable to initialize your personal storage. Check the configured storage directory and PHP write permissions.';
        }
    }

    public function initializePersonalFolder(User $user)
    {
        return DB::transaction(function () use ($user) {
            $status = $this->personalFolderStatus($user);
            if ($status['state'] === 'ready') {
                return $status['directory'];
            }
            if (!$status['can_create']) {
                throw new RuntimeException($status['message']);
            }

            $profile = $this->profile($user);
            if (!$profile->web_disk_directory) {
                $profile->update(['web_disk_directory' => $status['directory']]);
            }
            $this->root($user);
            $profile->update(['last_error' => null]);

            return $profile->web_disk_directory;
        });
    }

    // Never create a missing mount or follow a symlink into a different user's files.
    private function nativePersonalRoot($localRoot, $relativeRoot, $userId)
    {
        StorageLayout::assertPersonalDirectory($relativeRoot, $userId);
        $base = realpath($localRoot);
        $candidate = StorageLayout::physicalDirectory($relativeRoot, $localRoot);

        $media = (string) config('user_storage.encore_media_directory');
        if (StorageLayout::sharesStorageRoot() && StorageLayout::personalDirectory() === null) {
            throw new RuntimeException('Root-level Encore Media requires USER_STORAGE_PERSONAL_DIRECTORY.');
        }
        if ($media !== '' && !StorageLayout::sharesStorageRoot()) {
            $absolute = preg_match('/^(?:[A-Za-z]:|[\\\\\\/])/', $media)
                ? $media : $base . DIRECTORY_SEPARATOR . $media;
            $mediaPath = realpath($absolute) ?: $absolute;
            $personal = rtrim(str_replace('\\', '/', $candidate), '/');
            $shared = rtrim(str_replace('\\', '/', $mediaPath), '/');
            if (DIRECTORY_SEPARATOR === '\\') {
                $personal = strtolower($personal);
                $shared = strtolower($shared);
            }
            if ($personal === $shared || strpos($personal . '/', $shared . '/') === 0 || strpos($shared . '/', $personal . '/') === 0) {
                throw new RuntimeException('Personal storage and Encore Media must have separate directories.');
            }
        }

        foreach (self::INTERNAL_DIRECTORIES as $directory) {
            if (is_link($candidate . DIRECTORY_SEPARATOR . $directory)) {
                throw new RuntimeException('Invalid internal storage directory.');
            }
        }

        return $candidate;
    }

    public function absolutePath(User $user, $relativePath = '')
    {
        $root = $this->root($user);
        $relativePath = $this->normaliseRelativePath($relativePath);

        if (config('user_storage.driver') === 'native') {
            $path = $root;
            foreach ($relativePath === '' ? [] : explode('/', $relativePath) as $segment) {
                $path .= DIRECTORY_SEPARATOR . $segment;
                if (is_link($path)) {
                    throw new RuntimeException('Symbolic links are not available in personal storage.');
                }
            }
            return $path;
        }

        return $relativePath === ''
            ? $root
            : $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    }

    public function syncDirectory(User $user, UserStorageItem $parent = null)
    {
        if ($parent) {
            $this->assertOwner($user, $parent);
            if (!$parent->is_directory || $parent->trashed_at) {
                throw new RuntimeException('The selected folder is not available.');
            }
        }

        $parentPath = $parent ? $parent->relative_path : '';
        $absoluteDirectory = $this->absolutePath($user, $parentPath);

        if (!is_dir($absoluteDirectory)) {
            throw new RuntimeException('The requested folder does not exist.');
        }

        $seen = [];
        $entries = scandir($absoluteDirectory);
        if ($entries === false) {
            throw new RuntimeException('Unable to read the storage directory.');
        }

        foreach ($entries as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }

            if ($parent === null && in_array($name, self::INTERNAL_DIRECTORIES, true)) {
                continue;
            }

            $absolutePath = $absoluteDirectory . DIRECTORY_SEPARATOR . $name;
            if (is_link($absolutePath)) {
                continue;
            }

            $relativePath = ltrim($parentPath . '/' . $name, '/');
            $inode = @fileinode($absolutePath);
            $inode = $inode === false ? null : (string) $inode;

            $item = UserStorageItem::where('owner_id', $user->id)
                ->whereNull('trashed_at')
                ->where('relative_path', $relativePath)
                ->first();

            if (!$item && $inode) {
                $item = UserStorageItem::where('owner_id', $user->id)
                    ->whereNull('trashed_at')
                    ->where('filesystem_inode', $inode)
                    ->first();
            }

            if (!$item) {
                $item = new UserStorageItem();
                $item->uuid = (string) Str::uuid();
                $item->owner_id = $user->id;
            }

            $isDirectory = is_dir($absolutePath);
            $modified = @filemtime($absolutePath);

            $item->parent_id = $parent ? $parent->id : null;
            $item->name = $name;
            $item->relative_path = $relativePath;
            $item->is_directory = $isDirectory;
            $item->mime_type = $isDirectory ? 'inode/directory' : $this->mimeType($absolutePath);
            $item->extension = $isDirectory ? null : strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $item->size = $isDirectory ? $this->directorySize($absolutePath) : (int) @filesize($absolutePath);
            $item->filesystem_inode = $inode;
            $item->filesystem_modified_at = $modified ? date('Y-m-d H:i:s', $modified) : null;

            if (!$item->exists || $item->isDirty()) {
                $item->save();
            }

            $seen[] = $item->id;
        }

        $missing = UserStorageItem::where('owner_id', $user->id)
            ->where('parent_id', $parent ? $parent->id : null)
            ->whereNull('trashed_at');

        if ($seen) {
            $missing->whereNotIn('id', $seen);
        }

        foreach ($missing->get() as $missingItem) {
            if (!file_exists($this->absolutePath($user, $missingItem->relative_path))) {
                $this->removeMetadata($missingItem);
            }
        }

        return UserStorageItem::where('owner_id', $user->id)
            ->where('parent_id', $parent ? $parent->id : null)
            ->whereNull('trashed_at')
            ->orderBy('is_directory', 'desc')
            ->orderBy('name')
            ->get();
    }

    public function syncTree(User $user, UserStorageItem $parent = null)
    {
        $items = $this->syncDirectory($user, $parent);

        foreach ($items->where('is_directory', true) as $directory) {
            $this->syncTree($user, $directory);
        }

        $this->refreshUsage($user);
    }

    public function createFolder(User $user, $name, UserStorageItem $parent = null)
    {
        $name = $this->safeName($name);
        $parentPath = $parent ? $parent->relative_path : '';

        if ($parent) {
            $this->assertOwner($user, $parent);
            if (!$parent->is_directory || $parent->trashed_at) {
                throw new RuntimeException('The destination is not an active folder.');
            }
        }

        $relativePath = ltrim($parentPath . '/' . $name, '/');
        $absolutePath = $this->absolutePath($user, $relativePath);

        if (file_exists($absolutePath)) {
            throw new RuntimeException('A file or folder with this name already exists.');
        }

        if (!mkdir($absolutePath, 0750, true) && !is_dir($absolutePath)) {
            throw new RuntimeException('Unable to create the folder.');
        }

        $item = UserStorageItem::create([
            'uuid' => (string) Str::uuid(),
            'owner_id' => $user->id,
            'parent_id' => $parent ? $parent->id : null,
            'name' => $name,
            'relative_path' => $relativePath,
            'is_directory' => true,
            'mime_type' => 'inode/directory',
            'filesystem_inode' => (string) @fileinode($absolutePath),
            'filesystem_modified_at' => now(),
        ]);

        $this->activity($user, $item, 'folder_created');

        return $item;
    }

    public function rename(User $user, UserStorageItem $item, $newName)
    {
        $this->assertOwner($user, $item);
        if ($item->trashed_at) {
            throw new RuntimeException('Restore the item before renaming.');
        }
        $newName = $this->safeName($newName);
        $oldRelative = $item->relative_path;
        $parentPath = dirname($oldRelative) === '.' ? '' : dirname($oldRelative);
        $newRelative = ltrim(($parentPath ? $parentPath . '/' : '') . $newName, '/');

        $source = $this->absolutePath($user, $oldRelative);
        $destination = $this->absolutePath($user, $newRelative);

        if (!file_exists($source)) {
            throw new RuntimeException('The item no longer exists on the server.');
        }
        if (file_exists($destination)) {
            throw new RuntimeException('A file or folder with this name already exists.');
        }
        if (!rename($source, $destination)) {
            throw new RuntimeException('Unable to rename the item.');
        }

        DB::transaction(function () use ($item, $oldRelative, $newRelative, $newName) {
            $item->update([
                'name' => $newName,
                'relative_path' => $newRelative,
                'extension' => $item->is_directory ? null : strtolower(pathinfo($newName, PATHINFO_EXTENSION)),
                'filesystem_modified_at' => now(),
            ]);
            $this->updateDescendantPaths($item, $oldRelative, $newRelative);
        });

        $this->activity($user, $item, 'renamed', ['from' => $oldRelative, 'to' => $newRelative]);

        return $item->fresh();
    }

    public function move(User $user, UserStorageItem $item, UserStorageItem $destination = null)
    {
        $this->assertOwner($user, $item);
        if ($item->trashed_at) {
            throw new RuntimeException('Restore the item before moving.');
        }
        if ($destination) {
            $this->assertOwner($user, $destination);
            if (!$destination->is_directory || $destination->trashed_at) {
                throw new RuntimeException('The destination is not a valid folder.');
            }
            if ($destination->id === $item->id || strpos($destination->relative_path . '/', $item->relative_path . '/') === 0) {
                throw new RuntimeException('A folder cannot be moved inside itself.');
            }
        }

        $oldRelative = $item->relative_path;
        $newRelative = ltrim(($destination ? $destination->relative_path . '/' : '') . $item->name, '/');
        if ($oldRelative === $newRelative) {
            return $item;
        }

        $source = $this->absolutePath($user, $oldRelative);
        $target = $this->absolutePath($user, $newRelative);
        if (file_exists($target)) {
            throw new RuntimeException('The destination already contains an item with this name.');
        }
        if (!rename($source, $target)) {
            throw new RuntimeException('Unable to move the item.');
        }

        DB::transaction(function () use ($item, $destination, $oldRelative, $newRelative) {
            $item->update([
                'parent_id' => $destination ? $destination->id : null,
                'relative_path' => $newRelative,
                'filesystem_modified_at' => now(),
            ]);
            $this->updateDescendantPaths($item, $oldRelative, $newRelative);
        });

        $this->activity($user, $item, 'moved', ['from' => $oldRelative, 'to' => $newRelative]);

        return $item->fresh();
    }

    public function copy(User $user, UserStorageItem $item, UserStorageItem $destination = null)
    {
        $this->assertOwner($user, $item);
        if ($item->trashed_at) {
            throw new RuntimeException('Restore the item before copying.');
        }
        if ($destination) {
            $this->assertOwner($user, $destination);
            if (!$destination->is_directory || $destination->trashed_at) {
                throw new RuntimeException('The destination is not an active folder.');
            }
            if ($destination->id === $item->id || strpos($destination->relative_path . '/', $item->relative_path . '/') === 0) {
                throw new RuntimeException('A folder cannot be copied inside itself.');
            }
        }

        $destinationDirectory = $destination ? $destination->relative_path : '';
        $name = $this->uniqueName($user, $destinationDirectory, $item->name);
        $relative = ltrim(($destinationDirectory ? $destinationDirectory . '/' : '') . $name, '/');
        $source = $this->absolutePath($user, $item->relative_path);
        $target = $this->absolutePath($user, $relative);

        DB::transaction(function () use ($user, $item, $source, $target) {
            $profile = UserStorageProfile::where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            if ($this->refreshUsage($user) + $this->directorySize($source) > $profile->quota_bytes) {
                throw new RuntimeException('Personal storage quota exceeded.');
            }
            if (!file_exists($source) || file_exists($target) || is_link($target)) {
                throw new RuntimeException('The source is missing or the destination already exists.');
            }
            $staging = $this->absolutePath($user, '.uploads/copy-' . Str::uuid());
            if (!mkdir($staging, 0750)) {
                throw new RuntimeException('Unable to stage the copy.');
            }
            $temporary = $staging . DIRECTORY_SEPARATOR . 'item';
            try {
                if ($item->is_directory) {
                    $this->copyDirectory($source, $temporary);
                } elseif (!copy($source, $temporary)) {
                    throw new RuntimeException('Unable to copy the file.');
                }
                if ($this->directorySize($this->root($user)) > $profile->quota_bytes) {
                    throw new RuntimeException('Personal storage quota exceeded.');
                }
                if (file_exists($target) || is_link($target) || !rename($temporary, $target)) {
                    throw new RuntimeException('Unable to save the copy without overwriting another item.');
                }
            } finally {
                $this->deletePath($staging);
            }
            $this->refreshUsage($user);
        });

        $this->syncDirectory($user, $destination);
        $copy = UserStorageItem::where('owner_id', $user->id)
            ->where('relative_path', $relative)
            ->whereNull('trashed_at')
            ->firstOrFail();

        if ($copy->is_directory) {
            $this->syncTree($user, $copy);
        }

        $this->activity($user, $copy, 'copied', ['source' => $item->relative_path]);

        return $copy;
    }

    public function trash(User $user, UserStorageItem $item)
    {
        $this->assertOwner($user, $item);
        if ($item->trashed_at) {
            return $item;
        }

        $source = $this->absolutePath($user, $item->relative_path);
        $trashRelative = '.trash/' . $item->uuid . '-' . $item->name;
        $target = $this->absolutePath($user, $trashRelative);

        if (!file_exists($source) || file_exists($target) || !rename($source, $target)) {
            throw new RuntimeException('Unable to move the item to trash.');
        }

        $oldRelative = $item->relative_path;
        DB::transaction(function () use ($item, $oldRelative, $trashRelative) {
            $item->update([
                'original_relative_path' => $oldRelative,
                'parent_id' => null,
                'relative_path' => $trashRelative,
                'trashed_at' => now(),
            ]);
            $this->markDescendantsTrashed($item, $oldRelative, $trashRelative);
        });

        $this->activity($user, $item, 'trashed', ['from' => $oldRelative]);

        return $item->fresh();
    }

    public function restore(User $user, UserStorageItem $item)
    {
        $this->assertOwner($user, $item);
        if (!$item->trashed_at) {
            return $item;
        }

        $original = $item->original_relative_path ?: $item->name;
        $parentDirectory = dirname($original) === '.' ? '' : dirname($original);
        $name = $this->uniqueName($user, $parentDirectory, basename($original));
        $restoredRelative = ltrim(($parentDirectory ? $parentDirectory . '/' : '') . $name, '/');

        $source = $this->absolutePath($user, $item->relative_path);
        $target = $this->absolutePath($user, $restoredRelative);
        $targetDirectory = dirname($target);
        if (!is_dir($targetDirectory)) {
            @mkdir($targetDirectory, 0750, true);
        }
        if (!file_exists($source) || !rename($source, $target)) {
            throw new RuntimeException('Unable to restore the item; the trash file may be missing.');
        }

        $oldTrashRelative = $item->relative_path;
        $restoredParentPath = dirname($restoredRelative) === '.' ? '' : dirname($restoredRelative);
        $restoredParent = $restoredParentPath
            ? UserStorageItem::where('owner_id', $user->id)
                ->where('relative_path', $restoredParentPath)
                ->whereNull('trashed_at')
                ->first()
            : null;

        DB::transaction(function () use ($item, $restoredRelative, $name, $oldTrashRelative, $restoredParent) {
            $item->update([
                'name' => $name,
                'relative_path' => $restoredRelative,
                'original_relative_path' => null,
                'trashed_at' => null,
                'parent_id' => $restoredParent ? $restoredParent->id : null,
            ]);
            $this->restoreDescendants($item, $oldTrashRelative, $restoredRelative);
        });

        $this->activity($user, $item, 'restored');

        return $item->fresh();
    }

    public function deletePermanently(User $user, UserStorageItem $item)
    {
        $this->assertOwner($user, $item);
        if (!$item->trashed_at) {
            throw new RuntimeException('Only items in trash can be permanently deleted.');
        }

        $path = $this->absolutePath($user, $item->relative_path);
        $this->deletePath($path);
        if (file_exists($path) || is_link($path)) {
            throw new RuntimeException('Unable to permanently delete all files in the item.');
        }
        $this->deleteStoredVersions($user, $item);
        $this->activity($user, $item, 'deleted_permanently');
        $this->removeMetadata($item);
        $this->refreshUsage($user);
    }

    public function emptyTrash(User $user)
    {
        $items = UserStorageItem::where('owner_id', $user->id)
            ->whereNotNull('trashed_at')
            ->with('parent')
            ->get()
            ->filter(function ($item) {
                return !$item->parent || !$item->parent->trashed_at;
            });

        foreach ($items as $item) {
            $this->deletePermanently($user, $item);
        }
    }

    public function toggleStar(User $user, UserStorageItem $item)
    {
        $this->assertOwner($user, $item);
        $item->update(['is_starred' => !$item->is_starred]);
        $this->activity($user, $item, $item->is_starred ? 'starred' : 'unstarred');

        return $item;
    }

    protected function uploadChunkSize()
    {
        // Leave room for multipart fields and headers within post_max_size.
        $serverLimit = UploadedFile::getMaxFilesize() - 64 * 1024;
        $configuredSize = (int) config('user_storage.upload_chunk_bytes', 512 * 1024);
        $size = (int) min($configuredSize, 5 * 1024 * 1024, $serverLimit);
        if ($size <= 0) {
            throw new RuntimeException('The server upload limit is too small. Check upload_max_filesize, post_max_size and USER_STORAGE_UPLOAD_CHUNK_BYTES.');
        }

        return $size;
    }

    public function startUpload(User $user, array $data)
    {
        $profile = $this->profile($user);
        $settings = UserStorageSetting::firstOrFail();
        $size = (int) $data['size'];
        $name = $this->safeName($data['name']);
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $blocked = array_filter(array_map('trim', explode(',', strtolower((string) $settings->blocked_extensions))));

        if ($size <= 0 || $size > (int) $settings->max_upload_bytes) {
            throw new RuntimeException('This file exceeds the maximum upload size.');
        }
        if ($extension && in_array($extension, $blocked, true)) {
            throw new RuntimeException('This file type is blocked by the storage policy.');
        }

        $used = $this->directorySize($this->root($user));
        if ($used + $size > (int) $profile->quota_bytes) {
            throw new RuntimeException('This upload would exceed your storage quota.');
        }

        $parent = null;
        if (!empty($data['parent_id'])) {
            $parent = UserStorageItem::findOrFail($data['parent_id']);
            $this->assertOwner($user, $parent);
            if (!$parent->is_directory || $parent->trashed_at) {
                throw new RuntimeException('The upload destination is not an active folder.');
            }
        }

        if (!empty($data['relative_directory'])) {
            $parent = $this->ensureFolderPath($user, $parent, $data['relative_directory']);
        }

        $replacement = null;
        if (!empty($data['replace_item_id'])) {
            $replacement = UserStorageItem::findOrFail($data['replace_item_id']);
            $this->assertOwner($user, $replacement);
            if ($replacement->is_directory || $replacement->trashed_at) {
                throw new RuntimeException('Folders and trashed files cannot be replaced.');
            }
        }

        $chunkSize = $this->uploadChunkSize();
        $uuid = (string) Str::uuid();
        $temporaryRelative = '.uploads/' . $uuid;
        $temporaryPath = $this->absolutePath($user, $temporaryRelative);
        if (!is_dir($temporaryPath) && !mkdir($temporaryPath, 0750, true)) {
            throw new RuntimeException('Unable to initialise the upload.');
        }

        $totalChunks = (int) ceil($size / $chunkSize);

        $upload = UserStorageUpload::create([
            'uuid' => $uuid,
            'user_id' => $user->id,
            'parent_id' => $parent ? $parent->id : null,
            'replace_item_id' => $replacement ? $replacement->id : null,
            'original_name' => $name,
            'temporary_path' => $temporaryRelative,
            'total_size' => $size,
            'chunk_size' => $chunkSize,
            'total_chunks' => $totalChunks,
            'uploaded_chunks' => 0,
            'expected_checksum' => !empty($data['checksum']) ? strtolower($data['checksum']) : null,
            'status' => 'pending',
            'expires_at' => now()->addDay(),
        ]);

        // MariaDB and PHP can use different timezones on shared hosting. Let the
        // database calculate the expiry so later database comparisons use the
        // same clock that stored the value.
        UserStorageUpload::whereKey($upload->getKey())->update([
            'expires_at' => $this->uploadExpiryExpression(),
        ]);

        return $upload->fresh();
    }

    public function uploadStatus(User $user, UserStorageUpload $upload, $verify = false)
    {
        $this->assertUploadOwner($user, $upload);
        $upload->refresh();
        $status = strtolower(trim((string) $upload->status));
        if ($status !== 'completed' && ($status !== 'pending' || $this->uploadHasExpired($upload))) {
            throw new RuntimeException('This upload session has expired or is unavailable. Please start the upload again.');
        }
        $received = [];
        $hashes = [];
        if ($status === 'pending') {
            $directory = $this->absolutePath($user, $upload->temporary_path);
            for ($index = 0; $index < $upload->total_chunks; $index++) {
                $path = $directory . DIRECTORY_SEPARATOR . str_pad((string) $index, 8, '0', STR_PAD_LEFT) . '.part';
                $expected = min($upload->chunk_size, $upload->total_size - $index * $upload->chunk_size);
                if (is_file($path) && filesize($path) === $expected) {
                    $received[] = $index;
                    if ($verify) {
                        $hashes[$index] = hash_file('sha256', $path);
                    }
                }
            }
        }
        return ['success' => true, 'status' => $status, 'received_chunks' => $received,
            'chunk_hashes' => (object) $hashes, 'upload_id' => $upload->id,
            'chunk_size' => $upload->chunk_size, 'total_chunks' => $upload->total_chunks,
            'total_size' => $upload->total_size, 'name' => $upload->original_name];
    }

    public function storeChunk(User $user, UserStorageUpload $upload, $index, UploadedFile $chunk)
    {
        $this->assertUploadOwner($user, $upload);
        $upload->refresh();
        $index = (int) $index;

        if (strtolower(trim((string) $upload->status)) !== 'pending') {
            throw new RuntimeException('This upload session is no longer available.');
        }
        if ($this->uploadHasExpired($upload)) {
            throw new RuntimeException('This upload session has expired. Please start the upload again.');
        }
        if ($index < 0 || $index >= $upload->total_chunks) {
            throw new RuntimeException('Invalid upload chunk.');
        }
        $expectedSize = min($upload->chunk_size, $upload->total_size - $index * $upload->chunk_size);
        if ($chunk->getSize() !== $expectedSize) {
            throw new RuntimeException('The upload chunk size does not match the expected size.');
        }

        $directory = $this->absolutePath($user, $upload->temporary_path);
        if (!is_dir($directory)) {
            @mkdir($directory, 0750, true);
        }

        $filename = str_pad((string) $index, 8, '0', STR_PAD_LEFT) . '.part';
        $chunk->move($directory, $filename);

        $uploadedChunks = count(glob($directory . DIRECTORY_SEPARATOR . '*.part'));

        // Keep an active upload alive for 24 hours from its latest successful
        // chunk. The database owns this timestamp to avoid PHP/DB timezone drift.
        UserStorageUpload::whereKey($upload->getKey())->update([
            'uploaded_chunks' => $uploadedChunks,
            'expires_at' => $this->uploadExpiryExpression(),
        ]);

        return $upload->fresh();
    }

    public function completeUpload(User $user, UserStorageUpload $upload)
    {
        $this->assertUploadOwner($user, $upload);

        // A disconnected browser may retry while the original request is still
        // assembling the file. Serialize finalization to avoid duplicate saves.
        return DB::transaction(function () use ($user, $upload) {
            $locked = UserStorageUpload::whereKey($upload->getKey())->lockForUpdate()->firstOrFail();
            return $this->finishUpload($user, $locked);
        });
    }

    private function finishUpload(User $user, UserStorageUpload $upload)
    {
        $this->assertUploadOwner($user, $upload);
        $upload->refresh();

        if (strtolower(trim((string) $upload->status)) !== 'pending') {
            throw new RuntimeException('This upload session has already been completed.');
        }
        if ($this->uploadHasExpired($upload)) {
            throw new RuntimeException('This upload session has expired. Please start the upload again.');
        }

        $temporaryDirectory = $this->absolutePath($user, $upload->temporary_path);
        $parts = glob($temporaryDirectory . DIRECTORY_SEPARATOR . '*.part');
        sort($parts, SORT_NATURAL);

        if (count($parts) !== $upload->total_chunks) {
            throw new RuntimeException('Some upload chunks are missing.');
        }

        $assembledPath = $temporaryDirectory . DIRECTORY_SEPARATOR . 'assembled.upload';
        $output = fopen($assembledPath, 'wb');
        if (!$output) {
            throw new RuntimeException('Unable to assemble the uploaded file.');
        }

        foreach ($parts as $part) {
            $input = fopen($part, 'rb');
            if (!$input) {
                fclose($output);
                throw new RuntimeException('Unable to read an upload chunk.');
            }
            stream_copy_to_stream($input, $output);
            fclose($input);
        }
        fclose($output);

        if ((int) filesize($assembledPath) !== (int) $upload->total_size) {
            throw new RuntimeException('The assembled file size does not match the original upload.');
        }

        $checksum = hash_file('sha256', $assembledPath);
        if ($upload->expected_checksum && !hash_equals($upload->expected_checksum, $checksum)) {
            throw new RuntimeException('The uploaded file checksum is invalid.');
        }

        $profile = $this->profile($user);
        $replacementForQuota = $upload->replace_item_id
            ? UserStorageItem::where('owner_id', $user->id)->findOrFail($upload->replace_item_id)
            : null;
        $replacementSize = 0;
        $versionReserve = 0;

        if ($replacementForQuota) {
            $replacementPath = $this->absolutePath($user, $replacementForQuota->relative_path);
            $replacementSize = is_file($replacementPath)
                ? (int) filesize($replacementPath)
                : (int) $replacementForQuota->size;
            $versioning = UserStorageSetting::where('id', 1)->value('versioning_enabled');
            $versionReserve = $versioning ? $replacementSize : 0;
        }

        $currentPhysicalUsage = $this->directorySize($this->root($user));
        $temporaryUsage = $this->directorySize($temporaryDirectory);
        $projectedUsage = $currentPhysicalUsage - $temporaryUsage
            - $replacementSize + (int) $upload->total_size + $versionReserve;

        if ($projectedUsage > (int) $profile->quota_bytes) {
            throw new RuntimeException('Completing this upload would exceed your storage quota.');
        }

        $item = DB::transaction(function () use ($user, $upload, $assembledPath, $checksum) {
            $replacement = $upload->replace_item_id
                ? UserStorageItem::where('owner_id', $user->id)->findOrFail($upload->replace_item_id)
                : null;

            if ($replacement) {
                if ($replacement->trashed_at || $replacement->is_directory) {
                    throw new RuntimeException('The replacement file is no longer available.');
                }
                $this->createVersion($user, $replacement);
                $relativePath = $replacement->relative_path;
                $destination = $this->absolutePath($user, $relativePath);
                if (file_exists($destination)) {
                    @unlink($destination);
                }
                if (!rename($assembledPath, $destination)) {
                    throw new RuntimeException('Unable to replace the file.');
                }
                $item = $replacement;
            } else {
                $parent = $upload->parent_id
                    ? UserStorageItem::where('owner_id', $user->id)->findOrFail($upload->parent_id)
                    : null;
                if ($parent && (!$parent->is_directory || $parent->trashed_at)) {
                    throw new RuntimeException('The upload destination is no longer available.');
                }
                $parentPath = $parent ? $parent->relative_path : '';
                $name = $this->uniqueName($user, $parentPath, $upload->original_name);
                $relativePath = ltrim(($parentPath ? $parentPath . '/' : '') . $name, '/');
                $destination = $this->absolutePath($user, $relativePath);

                if (!rename($assembledPath, $destination)) {
                    throw new RuntimeException('Unable to save the uploaded file.');
                }

                $item = new UserStorageItem();
                $item->uuid = (string) Str::uuid();
                $item->owner_id = $user->id;
                $item->parent_id = $parent ? $parent->id : null;
                $item->name = $name;
                $item->relative_path = $relativePath;
                $item->is_directory = false;
            }

            $item->mime_type = $this->mimeType($destination);
            $item->extension = strtolower(pathinfo($destination, PATHINFO_EXTENSION));
            $item->size = (int) filesize($destination);
            $item->checksum = $checksum;
            $item->filesystem_inode = (string) @fileinode($destination);
            $item->filesystem_modified_at = now();
            $item->save();

            $upload->update(['status' => 'completed']);
            return $item;
        });

        $this->deletePath($temporaryDirectory);
        $this->activity($user, $item, $upload->replace_item_id ? 'version_uploaded' : 'uploaded');
        $this->refreshUsage($user);

        return $item;
    }

    public function restoreVersion(User $user, UserStorageVersion $version)
    {
        $item = $version->item;
        $this->assertOwner($user, $item);
        $versionPath = $this->absolutePath($user, $version->relative_path);

        if (!is_file($versionPath)) {
            throw new RuntimeException('The selected version file is missing.');
        }

        $this->createVersion($user, $item);
        $destination = $this->absolutePath($user, $item->relative_path);
        if (!copy($versionPath, $destination)) {
            throw new RuntimeException('Unable to restore this file version.');
        }

        $item->update([
            'size' => (int) filesize($destination),
            'checksum' => hash_file('sha256', $destination),
            'mime_type' => $this->mimeType($destination),
            'filesystem_modified_at' => now(),
        ]);
        $this->activity($user, $item, 'version_restored', ['version' => $version->version_number]);
        $this->refreshUsage($user);

        return $item;
    }

    public function createVersion(User $user, UserStorageItem $item)
    {
        $settings = UserStorageSetting::first();
        if (!$settings || !$settings->versioning_enabled || $item->is_directory) {
            return null;
        }

        $source = $this->absolutePath($user, $item->relative_path);
        if (!is_file($source)) {
            return null;
        }

        $versionNumber = ((int) UserStorageVersion::where('item_id', $item->id)->max('version_number')) + 1;
        $relative = '.versions/' . $item->uuid . '/' . $versionNumber . '-' . $item->name;
        $destination = $this->absolutePath($user, $relative);
        if (!is_dir(dirname($destination))) {
            @mkdir(dirname($destination), 0750, true);
        }
        if (!copy($source, $destination)) {
            throw new RuntimeException('Unable to save the previous file version.');
        }

        return UserStorageVersion::create([
            'item_id' => $item->id,
            'created_by' => $user->id,
            'version_number' => $versionNumber,
            'relative_path' => $relative,
            'size' => (int) filesize($destination),
            'checksum' => hash_file('sha256', $destination),
            'mime_type' => $item->mime_type,
            'created_at' => now(),
        ]);
    }

    public function purgeExpiredUploads()
    {
        $uploads = UserStorageUpload::where('expires_at', '<=', DB::raw('CURRENT_TIMESTAMP'))
            ->where('status', '<>', 'completed')
            ->get();

        foreach ($uploads as $upload) {
            $user = User::find($upload->user_id);
            if ($user) {
                try {
                    $this->deletePath($this->absolutePath($user, $upload->temporary_path));
                } catch (RuntimeException $exception) {
                    // A disabled or unmigrated profile must not prevent other users' cleanup.
                    continue;
                }
            }
            $upload->delete();
        }

        UserStorageUpload::where('status', 'completed')
            ->where('updated_at', '<=', now()->subDays(7))
            ->delete();

        return $uploads->count();
    }

    public function refreshUsage(User $user)
    {
        $profile = $this->profile($user);
        $used = $this->directorySize($this->root($user));
        $profile->update([
            'used_bytes' => $used,
            'last_usage_scan_at' => now(),
            'last_error' => null,
        ]);

        return $used;
    }

    public function activity(User $user, UserStorageItem $item = null, $action = null, array $metadata = [])
    {
        UserStorageActivity::create([
            'user_id' => $user->id,
            'item_id' => $item ? $item->id : null,
            'action' => $action,
            'metadata' => $metadata ?: null,
            'created_at' => now(),
        ]);
    }

    public function assertOwner(User $user, UserStorageItem $item)
    {
        if ((int) $item->owner_id !== (int) $user->id) {
            throw new RuntimeException('You do not have permission to modify this item.');
        }
    }

    /**
     * Direct shares visible on the Shared landing page. Incoming shares never
     * include other recipients' grants; outgoing shares include public links.
     */
    public function sharedEntries(User $user, $people = 'all')
    {
        $query = UserStorageShare::with(['item.owner', 'recipient'])
            ->available()
            ->whereHas('item', function ($items) {
                $items->whereNull('trashed_at')
                    ->whereColumn('user_storage_items.owner_id', 'user_storage_shares.owner_id');
            });

        if (in_array($people, ['shared-by-me', 'owned-by-me'], true)) {
            $query->where('owner_id', $user->id);
        } elseif ($people === 'shared-with-me') {
            $query->where('shared_with_user_id', $user->id)
                ->where('owner_id', '<>', $user->id);
        } else {
            $query->where(function ($involving) use ($user) {
                $involving->where('owner_id', $user->id)
                    ->orWhere('shared_with_user_id', $user->id);
            });
        }

        $settings = UserStorageSetting::first();
        return $query->orderByDesc('updated_at')->get()->filter(function ($share) use ($user, $settings) {
            return $share->item && StorageShareService::activeItem($share->item)
                && ((int) $share->owner_id === (int) $user->id
                    || ($share->share_type === 'internal' && $settings && $settings->allow_internal_sharing));
        })->values();
    }

    public function canView(User $user, UserStorageItem $item)
    {
        if ((int) $item->owner_id === (int) $user->id) return true;
        return $this->internalGrants($user, $item)->isNotEmpty();
    }

    public function canDownload(User $user, UserStorageItem $item): bool
    {
        if ((int) $item->owner_id === (int) $user->id) return true;
        $settings = UserStorageSetting::first();
        if ($item->is_directory && $settings && !$settings->allow_share_folder_download) return false;
        return $this->internalGrants($user, $item)->contains(function ($share) {
            return $share->allow_download;
        });
    }

    public function recordSharedAccess(User $user, UserStorageItem $item, string $action): void
    {
        if ((int) $item->owner_id === (int) $user->id) return;
        $grants = $this->internalGrants($user, $item);
        if ($action === 'downloaded') $grants = $grants->where('allow_download', true);
        if ($share = $grants->first()) {
            app(StorageShareService::class)->accessed($share, $item, $action);
        }
    }

    private function internalGrants(User $user, UserStorageItem $item)
    {
        $settings = UserStorageSetting::first();
        if (!$settings || !$settings->allow_internal_sharing || !StorageShareService::activeItem($item)) return collect();
        $ids = [];
        for ($cursor = $item; $cursor; $cursor = $cursor->parent) $ids[] = $cursor->id;
        return UserStorageShare::whereIn('item_id', $ids)->where('owner_id', $item->owner_id)
            ->where('shared_with_user_id', $user->id)->where('share_type', 'internal')->available()->get();
    }

    public function ownerFor(UserStorageItem $item)
    {
        return User::findOrFail($item->owner_id);
    }

    private function ensureFolderPath(User $user, UserStorageItem $parent = null, $relativeDirectory = '')
    {
        $relativeDirectory = $this->normaliseRelativePath($relativeDirectory);

        foreach (explode('/', $relativeDirectory) as $segment) {
            if ($segment === '') {
                continue;
            }

            $segment = $this->safeName($segment);
            $parentPath = $parent ? $parent->relative_path : '';
            $path = ltrim(($parentPath ? $parentPath . '/' : '') . $segment, '/');

            $existing = UserStorageItem::where('owner_id', $user->id)
                ->where('relative_path', $path)
                ->whereNull('trashed_at')
                ->where('is_directory', true)
                ->first();

            if ($existing) {
                $parent = $existing;
                continue;
            }

            $absolutePath = $this->absolutePath($user, $path);
            if (is_dir($absolutePath)) {
                $this->syncDirectory($user, $parent);
                $parent = UserStorageItem::where('owner_id', $user->id)
                    ->where('relative_path', $path)
                    ->whereNull('trashed_at')
                    ->firstOrFail();
            } else {
                $parent = $this->createFolder($user, $segment, $parent);
            }
        }

        return $parent;
    }

    private function assertUploadOwner(User $user, UserStorageUpload $upload)
    {
        if ((int) $upload->user_id !== (int) $user->id) {
            throw new RuntimeException('This upload session does not belong to you.');
        }
    }

    private function uploadExpiryExpression()
    {
        return DB::raw(DB::connection()->getDriverName() === 'sqlite'
            ? "datetime(CURRENT_TIMESTAMP, '+1 day')"
            : 'DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 1 DAY)');
    }

    private function uploadHasExpired(UserStorageUpload $upload)
    {
        return UserStorageUpload::whereKey($upload->getKey())
            ->where('expires_at', '<=', DB::raw('CURRENT_TIMESTAMP'))
            ->exists();
    }

    private function updateDescendantPaths(UserStorageItem $item, $oldPrefix, $newPrefix)
    {
        if (!$item->is_directory) {
            return;
        }

        foreach (UserStorageItem::where('owner_id', $item->owner_id)
            ->whereRaw("relative_path LIKE ? ESCAPE '!'", [str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $oldPrefix) . '/%'])
            ->get() as $child) {
            $child->update([
                'relative_path' => $newPrefix . substr($child->relative_path, strlen($oldPrefix)),
            ]);
        }
    }

    private function markDescendantsTrashed(UserStorageItem $item, $oldPrefix, $newPrefix)
    {
        if (!$item->is_directory) {
            return;
        }

        foreach (UserStorageItem::where('owner_id', $item->owner_id)
            ->whereRaw("relative_path LIKE ? ESCAPE '!'", [str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $oldPrefix) . '/%'])
            ->get() as $child) {
            $child->update([
                'relative_path' => $newPrefix . substr($child->relative_path, strlen($oldPrefix)),
                'trashed_at' => now(),
            ]);
        }
    }

    private function restoreDescendants(UserStorageItem $item, $oldPrefix, $newPrefix)
    {
        if (!$item->is_directory) {
            return;
        }

        foreach ($item->children()->get() as $child) {
            if (strpos($child->relative_path, $oldPrefix . '/') !== 0) {
                continue;
            }
            $child->update([
                'relative_path' => $newPrefix . substr($child->relative_path, strlen($oldPrefix)),
                'trashed_at' => null,
            ]);
            $this->restoreDescendants($child, $oldPrefix, $newPrefix);
        }
    }

    private function deleteStoredVersions(User $user, UserStorageItem $item)
    {
        foreach ($item->children()->get() as $child) {
            if ($child->trashed_at && strpos($child->relative_path, $item->relative_path . '/') !== 0) {
                continue;
            }
            $this->deleteStoredVersions($user, $child);
        }
        foreach (UserStorageVersion::where('item_id', $item->id)->get() as $version) {
            $relative = (string) $version->relative_path;
            if (strpos($relative, '.versions/' . $item->uuid . '/') !== 0) {
                throw new RuntimeException('Invalid stored version path.');
            }
            $path = $this->absolutePath($user, $relative);
            $this->deletePath($path);
            if (file_exists($path) || is_link($path)) {
                throw new RuntimeException('Unable to remove a stored file version.');
            }
        }
    }

    private function removeMetadata(UserStorageItem $item)
    {
        foreach ($item->children()->get() as $child) {
            if ($child->trashed_at && strpos($child->relative_path, $item->relative_path . '/') !== 0) {
                // Older releases retained parent_id on individually trashed items.
                $child->update(['parent_id' => null]);
                continue;
            }
            $this->removeMetadata($child);
        }

        UserStorageShare::where('item_id', $item->id)->delete();
        UserStorageVersion::where('item_id', $item->id)->delete();
        UserStorageActivity::where('item_id', $item->id)->update(['item_id' => null]);
        $item->delete();
    }

    private function normaliseRelativePath($path)
    {
        $path = str_replace('\\', '/', (string) $path);
        $segments = [];

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..' || strpos($segment, "\0") !== false) {
                throw new RuntimeException('Invalid storage path.');
            }
            $segments[] = $segment;
        }

        return implode('/', $segments);
    }

    private function safeName($name)
    {
        $name = trim((string) $name);

        if ($name === '' || strpos($name, '.') === 0 || preg_match('/[\/\\\\\x00-\x1F]/', $name)) {
            throw new RuntimeException('The file or folder name is invalid.');
        }

        if (config('user_storage.driver') === 'native' && (preg_match('/[\\x7f:*?"<>|]/', $name) || substr($name, -1) === '.')) {
            throw new RuntimeException('Use a Windows-compatible file or folder name.');
        }

        if (strlen($name) > 240) {
            throw new RuntimeException('The file or folder name is too long.');
        }

        return $name;
    }

    private function uniqueName(User $user, $directory, $name)
    {
        $name = $this->safeName($name);
        $base = pathinfo($name, PATHINFO_FILENAME);
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $candidate = $name;
        $counter = 1;

        while (file_exists($this->absolutePath($user, ltrim(($directory ? $directory . '/' : '') . $candidate, '/')))) {
            $candidate = $base . ' (' . $counter . ')' . ($extension ? '.' . $extension : '');
            $counter++;
        }

        return $candidate;
    }

    private function mimeType($path)
    {
        if (!is_file($path)) {
            return 'application/octet-stream';
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $path) : false;
        if ($finfo) {
            finfo_close($finfo);
        }

        return $mime ?: 'application/octet-stream';
    }

    private function directorySize($path)
    {
        if (!file_exists($path)) {
            return 0;
        }
        if (is_file($path)) {
            return (int) filesize($path);
        }

        $size = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && !$file->isLink()) {
                $size += $file->getSize();
            }
        }

        return $size;
    }

    private function copyDirectory($source, $destination)
    {
        if (!mkdir($destination, 0750)) {
            throw new RuntimeException('Unable to create the destination folder.');
        }

        $names = scandir($source);
        if ($names === false) {
            throw new RuntimeException('Unable to read the source folder.');
        }
        foreach ($names as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }

            $from = $source . DIRECTORY_SEPARATOR . $name;
            $to = $destination . DIRECTORY_SEPARATOR . $name;

            if (is_link($from)) {
                throw new RuntimeException('A folder containing symbolic links cannot be copied.');
            }
            if (is_dir($from)) {
                $this->copyDirectory($from, $to);
            } elseif (!copy($from, $to)) {
                throw new RuntimeException('Unable to copy a file.');
            }
        }
    }

    private function deletePath($path)
    {
        if (!file_exists($path) && !is_link($path)) {
            return;
        }
        if (is_file($path) || is_link($path)) {
            @unlink($path);
            return;
        }

        foreach (scandir($path) as $name) {
            if ($name !== '.' && $name !== '..') {
                $this->deletePath($path . DIRECTORY_SEPARATOR . $name);
            }
        }
        @rmdir($path);
    }
}
