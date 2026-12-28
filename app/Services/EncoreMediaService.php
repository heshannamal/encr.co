<?php

namespace App\Services;

use App\Models\EncoreMediaPermission;
use App\Models\User;
use App\Models\UserStorageSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class EncoreMediaService
{
    const INTERNAL_DIRECTORIES = ['.trash'];

    private $permissionCache = [];
    private $privateTopLevels;

    public function adminUserId()
    {
        return (int) config('user_storage.encore_media_admin_user_id', 1);
    }

    public function isAdmin(User $user)
    {
        return (int) $user->id === $this->adminUserId();
    }

    public function root()
    {
        $configured = trim((string) config('user_storage.encore_media_directory', 'EncoreStorage/Encore Media'));

        if (StorageLayout::sharesStorageRoot() && StorageLayout::personalDirectory() === null) {
            throw new RuntimeException('Root-level Encore Media requires USER_STORAGE_PERSONAL_DIRECTORY.');
        }
        if ($configured === '') {
            throw new RuntimeException('The Encore Media directory is not configured.');
        }

        $isAbsolute = preg_match('/^(?:[A-Za-z]:[\\\\\/]|[\\\\\/])/', $configured) === 1;
        $path = $isAbsolute
            ? $configured
            : rtrim((string) config('user_storage.local_root_path', storage_path('app')), '/\\')
                . DIRECTORY_SEPARATOR
                . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, trim($configured, '/\\'));

        if (!is_dir($path)) {
            throw new RuntimeException('The Encore Media directory does not exist on the server.');
        }

        $real = realpath($path);
        if ($real === false) {
            throw new RuntimeException('The Encore Media directory is not available.');
        }

        if (config('user_storage.driver') === 'native') {
            $base = realpath(config('user_storage.local_root_path'));
            if ($base !== false && $base === $real && !StorageLayout::sharesStorageRoot()) {
                throw new RuntimeException('Use USER_STORAGE_ENCORE_MEDIA_DIRECTORY=. and configure a personal directory to share the storage root.');
            }
        }
        return rtrim($real, DIRECTORY_SEPARATOR);
    }

    public function isAvailableTo(User $user)
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        return $this->activePermissions($user)
            ->contains(function ($permission) {
                return $permission->can_view;
            });
    }

    public function normaliseRelativePath($path)
    {
        $path = str_replace('\\', '/', trim((string) $path));
        $path = trim($path, '/');

        if ($path === '') {
            return '';
        }

        $parts = [];
        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if (strpos($part, '.') === 0 || strpos($part, "\0") !== false || strpos($part, ':') !== false) {
                throw new RuntimeException('Invalid Encore Media path.');
            }
            $parts[] = $part;
        }

        if ($parts && (strpos($parts[0], '.') === 0 || in_array($parts[0], self::INTERNAL_DIRECTORIES, true))) {
            throw new RuntimeException('Hidden Encore Media paths are not available.');
        }

        $relative = implode('/', $parts);
        if ($this->isPrivatePath($relative)) {
            throw new RuntimeException('Personal storage is not part of Encore Media.');
        }

        return $relative;
    }

    public function isPrivatePath($relativePath)
    {
        if (!StorageLayout::sharesStorageRoot() || $relativePath === '') {
            return false;
        }

        if ($this->privateTopLevels === null) {
            $this->privateTopLevels = StorageLayout::privateTopLevels();
        }

        $top = explode('/', trim(str_replace('\\', '/', $relativePath), '/'))[0];
        return in_array(strtolower(trim($top)), $this->privateTopLevels, true);
    }

    public function listDirectory(User $user, $relativePath = '', $search = '')
    {
        $relativePath = $this->normaliseRelativePath($relativePath);
        if (!$this->canTraverse($user, $relativePath)) {
            abort(403, 'You do not have access to this Encore Media folder.');
        }

        $directory = $this->existingPath($relativePath);
        if (!is_dir($directory)) {
            throw new RuntimeException('The requested Encore Media folder does not exist.');
        }

        $search = strtolower(trim((string) $search));
        $items = [];

        foreach (scandir($directory) as $name) {
            if ($name === '.' || $name === '..' || in_array($name, self::INTERNAL_DIRECTORIES, true)) {
                continue;
            }

            $absolute = $directory . DIRECTORY_SEPARATOR . $name;
            if (is_link($absolute)) {
                continue;
            }

            try {
                $itemPath = $this->normaliseRelativePath(($relativePath ? $relativePath . '/' : '') . $name);
            } catch (RuntimeException $exception) {
                continue;
            }
            $isDirectory = is_dir($absolute);

            if ($isDirectory) {
                if (!$this->canTraverse($user, $itemPath)) {
                    continue;
                }
            } elseif (!$this->can($user, $itemPath, 'view')) {
                continue;
            }

            if ($search !== '' && strpos(strtolower($name), $search) === false) {
                continue;
            }

            $modified = @filemtime($absolute);
            $items[] = [
                'name' => $name,
                'relative_path' => $itemPath,
                'is_directory' => $isDirectory,
                'mime_type' => $isDirectory ? 'inode/directory' : $this->mimeType($absolute),
                'extension' => $isDirectory ? null : strtolower(pathinfo($name, PATHINFO_EXTENSION)),
                'size' => $isDirectory ? null : max(0, (int) @filesize($absolute)),
                'modified_at' => $modified ? date('Y-m-d H:i:s', $modified) : null,
                'can_view' => $isDirectory ? $this->canTraverse($user, $itemPath) : $this->can($user, $itemPath, 'view'),
                'can_edit' => $this->can($user, $itemPath, 'edit'),
                'can_delete' => $this->can($user, $itemPath, 'delete'),
            ];
        }

        usort($items, function ($left, $right) {
            if ($left['is_directory'] !== $right['is_directory']) {
                return $left['is_directory'] ? -1 : 1;
            }
            return strcasecmp($left['name'], $right['name']);
        });

        return collect($items);
    }

    public function breadcrumbs(User $user, $relativePath)
    {
        $relativePath = $this->normaliseRelativePath($relativePath);
        $crumbs = collect();
        $path = '';

        foreach (array_filter(explode('/', $relativePath)) as $part) {
            $path = ltrim($path . '/' . $part, '/');
            if ($this->canTraverse($user, $path)) {
                $crumbs->push(['name' => $part, 'relative_path' => $path]);
            }
        }

        return $crumbs;
    }

    public function canTraverse(User $user, $relativePath)
    {
        try {
            $relativePath = $this->normaliseRelativePath($relativePath);
        } catch (RuntimeException $exception) {
            return false;
        }

        if ($this->isAdmin($user)) {
            return true;
        }

        if ($this->can($user, $relativePath, 'view')) {
            return true;
        }

        $prefix = $relativePath === '' ? '' : $relativePath . '/';

        return $this->activePermissions($user)->contains(function ($permission) use ($prefix) {
            return $permission->can_view
                && ($prefix === '' || strpos($permission->relative_path, $prefix) === 0);
        });
    }

    public function can(User $user, $relativePath, $ability = 'view')
    {
        try {
            $relativePath = $this->normaliseRelativePath($relativePath);
        } catch (RuntimeException $exception) {
            return false;
        }

        if ($this->isAdmin($user)) {
            return true;
        }

        $columns = [
            'view' => 'can_view',
            'edit' => 'can_edit',
            'delete' => 'can_delete',
        ];
        if (!isset($columns[$ability])) {
            return false;
        }

        $column = $columns[$ability];

        return $this->activePermissions($user)->contains(function ($permission) use ($relativePath, $column) {
            if (!$permission->{$column}) {
                return false;
            }

            $grantedPath = $this->normaliseRelativePath($permission->relative_path);

            return $grantedPath === ''
                || $relativePath === $grantedPath
                || strpos($relativePath, $grantedPath . '/') === 0;
        });
    }

    public function abilities(User $user, $relativePath)
    {
        return [
            'view' => $this->can($user, $relativePath, 'view') || $this->canTraverse($user, $relativePath),
            'edit' => $this->can($user, $relativePath, 'edit'),
            'delete' => $this->can($user, $relativePath, 'delete'),
        ];
    }

    public function createFolder(User $user, $parentPath, $name)
    {
        $parentPath = $this->normaliseRelativePath($parentPath);
        $this->assertCan($user, $parentPath, 'edit');

        $name = $this->safeName($name);
        $this->normaliseRelativePath(($parentPath ? $parentPath . '/' : '') . $name);
        $parent = $this->existingPath($parentPath);
        if (!is_dir($parent)) {
            throw new RuntimeException('The destination folder is not available.');
        }

        $target = $parent . DIRECTORY_SEPARATOR . $name;
        if (file_exists($target) || is_link($target)) {
            throw new RuntimeException('A file or folder with this name already exists.');
        }
        if (!mkdir($target, 0750, true) && !is_dir($target)) {
            throw new RuntimeException('Unable to create the folder.');
        }
    }

    public function upload(User $user, $parentPath, UploadedFile $file)
    {
        $parentPath = $this->normaliseRelativePath($parentPath);
        $this->assertCan($user, $parentPath, 'edit');

        $maximum = (int) config('user_storage.max_upload_bytes', 5 * 1024 * 1024 * 1024);
        if ((int) $file->getSize() <= 0 || (int) $file->getSize() > $maximum) {
            throw new RuntimeException('This file exceeds the configured upload limit.');
        }

        $name = $this->safeName($file->getClientOriginalName());
        $this->normaliseRelativePath(($parentPath ? $parentPath . '/' : '') . $name);
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $settings = UserStorageSetting::first();
        $blocked = $settings
            ? array_filter(array_map('trim', explode(',', strtolower((string) $settings->blocked_extensions))))
            : ['exe', 'bat', 'cmd', 'com', 'msi', 'ps1', 'sh'];

        if ($extension && in_array($extension, $blocked, true)) {
            throw new RuntimeException('This file type is blocked by the storage policy.');
        }

        $parent = $this->existingPath($parentPath);
        if (!is_dir($parent)) {
            throw new RuntimeException('The upload destination is not available.');
        }
        if (file_exists($parent . DIRECTORY_SEPARATOR . $name) || is_link($parent . DIRECTORY_SEPARATOR . $name)) {
            throw new RuntimeException('A file with this name already exists.');
        }

        $file->move($parent, $name);
    }

    public function rename(User $user, $relativePath, $newName)
    {
        $relativePath = $this->normaliseRelativePath($relativePath);
        if ($relativePath === '') {
            throw new RuntimeException('The Encore Media root cannot be renamed.');
        }
        $this->assertCan($user, $relativePath, 'edit');

        $source = $this->existingPath($relativePath);
        $newName = $this->safeName($newName);
        $parentPath = $this->normaliseRelativePath(dirname($relativePath) === '.' ? '' : dirname($relativePath));
        $destinationRelative = $this->normaliseRelativePath(($parentPath ? $parentPath . '/' : '') . $newName);
        $destination = dirname($source) . DIRECTORY_SEPARATOR . $newName;

        if (file_exists($destination) || is_link($destination)) {
            throw new RuntimeException('A file or folder with this name already exists.');
        }
        if (!@rename($source, $destination)) {
            throw new RuntimeException('Unable to rename the item.');
        }

        DB::transaction(function () use ($relativePath, $destinationRelative) {
            EncoreMediaPermission::where('relative_path', $relativePath)
                ->orWhereRaw("relative_path LIKE ? ESCAPE '!'", [$this->descendantPattern($relativePath)])
                ->get()
                ->each(function ($permission) use ($relativePath, $destinationRelative) {
                    $updatedPath = $permission->relative_path === $relativePath
                        ? $destinationRelative
                        : $destinationRelative . substr($permission->relative_path, strlen($relativePath));
                    $permission->update([
                        'relative_path' => $updatedPath,
                        'path_hash' => hash('sha256', $updatedPath),
                    ]);
                });
        });

        return $destinationRelative;
    }

    public function delete(User $user, $relativePath)
    {
        $relativePath = $this->normaliseRelativePath($relativePath);
        if ($relativePath === '') {
            throw new RuntimeException('The Encore Media root cannot be deleted.');
        }
        $this->assertCan($user, $relativePath, 'delete');

        $source = $this->existingPath($relativePath);
        $trash = $this->root() . DIRECTORY_SEPARATOR . '.trash';
        if (is_link($trash)) {
            throw new RuntimeException('Invalid Encore Media trash directory.');
        }
        if (!is_dir($trash) && !mkdir($trash, 0750, true) && !is_dir($trash)) {
            throw new RuntimeException('Unable to create the Encore Media trash directory.');
        }

        $target = $trash . DIRECTORY_SEPARATOR . date('YmdHis') . '-' . Str::uuid() . '-' . basename($source);
        if (!@rename($source, $target)) {
            throw new RuntimeException('Unable to move the item to Encore Media trash.');
        }

        EncoreMediaPermission::where('relative_path', $relativePath)
            ->orWhereRaw("relative_path LIKE ? ESCAPE '!'", [$this->descendantPattern($relativePath)])
            ->update(['active' => false]);
    }

    public function grant(User $admin, User $recipient, $relativePath, array $abilities, $expiresAt = null)
    {
        if (!$this->isAdmin($admin)) {
            abort(403);
        }
        if ($this->isAdmin($recipient)) {
            throw new RuntimeException('The Encore Media administrator already has full access.');
        }

        $relativePath = $this->normaliseRelativePath($relativePath);
        $absolute = $this->existingPath($relativePath);
        if (!is_dir($absolute)) {
            throw new RuntimeException('Encore Media access can only be granted to folders.');
        }

        $canEdit = !empty($abilities['edit']);
        $canDelete = !empty($abilities['delete']);

        unset($this->permissionCache[(int) $recipient->id]);
        return EncoreMediaPermission::updateOrCreate(
            [
                'user_id' => $recipient->id,
                'path_hash' => hash('sha256', $relativePath),
            ],
            [
                'relative_path' => $relativePath,
                'can_view' => true,
                'can_edit' => $canEdit,
                'can_delete' => $canDelete,
                'granted_by' => $admin->id,
                'expires_at' => $expiresAt,
                'active' => true,
            ]
        );
    }

    public function revoke(User $admin, EncoreMediaPermission $permission)
    {
        if (!$this->isAdmin($admin)) {
            abort(403);
        }

        $permission->update(['active' => false]);
        unset($this->permissionCache[(int) $permission->user_id]);
    }

    public function activePermissions(User $user)
    {
        $userId = (int) $user->id;
        if (!array_key_exists($userId, $this->permissionCache)) {
            $this->permissionCache[$userId] = EncoreMediaPermission::where('user_id', $userId)
                ->where('active', true)
                ->where(function ($query) {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->get()->filter(function ($permission) {
                    try {
                        $this->normaliseRelativePath($permission->relative_path);
                        return true;
                    } catch (RuntimeException $exception) {
                        return false;
                    }
                });
        }

        return $this->permissionCache[$userId];
    }

    public function existingPath($relativePath)
    {
        $relativePath = $this->normaliseRelativePath($relativePath);
        $root = $this->root();
        $candidate = $relativePath === ''
            ? $root
            : $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

        $check = $root;
        foreach ($relativePath === '' ? [] : explode('/', $relativePath) as $part) {
            $check .= DIRECTORY_SEPARATOR . $part;
            if (is_link($check)) {
                throw new RuntimeException('Symbolic links are not available in Encore Media.');
            }
        }

        $real = realpath($candidate);
        if ($real === false || !$this->insideRoot($real, $root)) {
            throw new RuntimeException('The requested Encore Media item does not exist.');
        }

        return $real;
    }

    public function mimeType($absolutePath)
    {
        if (function_exists('mime_content_type')) {
            return mime_content_type($absolutePath) ?: 'application/octet-stream';
        }

        return 'application/octet-stream';
    }

    public function isPreviewable($mime)
    {
        return strpos((string) $mime, 'image/') === 0
            || $mime === 'application/pdf'
            || strpos((string) $mime, 'text/') === 0;
    }

    private function assertCan(User $user, $relativePath, $ability)
    {
        if (!$this->can($user, $relativePath, $ability)) {
            abort(403, 'You do not have permission to ' . $ability . ' this Encore Media item.');
        }
    }

    private function descendantPattern($path)
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $path) . '/%';
    }

    private function insideRoot($path, $root)
    {
        $normalPath = rtrim(str_replace('\\', '/', $path), '/');
        $normalRoot = rtrim(str_replace('\\', '/', $root), '/');

        return $normalPath === $normalRoot || strpos($normalPath, $normalRoot . '/') === 0;
    }

    private function safeName($name)
    {
        $name = preg_replace('/[\\x00-\\x1F\\x7F]/u', '', (string) $name);
        $name = trim(str_replace(['/', '\\'], '', $name));

        if ($name === '' || $name === '.' || $name === '..' || strpos($name, '.') === 0) {
            throw new RuntimeException('Enter a valid non-hidden file or folder name.');
        }

        return mb_substr($name, 0, 240);
    }
}
