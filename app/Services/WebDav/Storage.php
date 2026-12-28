<?php

namespace App\Services\WebDav;

use App\Models\EncoreMediaPermission;
use App\Models\User;
use App\Models\UserStorageItem;
use App\Models\UserStorageSetting;
use App\Services\EncoreMediaService;
use App\Services\UserDriveService;
use Illuminate\Support\Facades\DB;
use Sabre\DAV\Exception;

/** Virtual paths never accept physical paths, hidden internals, or symbolic links. */
class Storage
{
    private $user;
    private $drive;
    private $media;

    public function __construct(User $user, UserDriveService $drive, EncoreMediaService $media)
    {
        $this->user = $user;
        $this->drive = $drive;
        $this->media = $media;
    }

    public function validateName($name)
    {
        if ($name === '' || $name[0] === '.' || strlen($name) > 240
            || preg_match('/[\\x00-\\x1f\\x7f\\\\\/:*?"<>|]/', $name)
            || trim($name) !== $name || substr($name, -1) === '.') {
            throw new Exception\Forbidden('Invalid or hidden storage name.');
        }
    }

    public function split($path)
    {
        $parts = explode('/', trim($path, '/'));
        foreach ($parts as $part) {
            $this->validateName($part);
        }
        $mount = array_shift($parts);
        if (!in_array($mount, ['My Drive', 'Encore Media'], true)) {
            throw new Exception\NotFound('Storage folder not found.');
        }
        return [$mount, implode('/', $parts)];
    }

    public function sibling($path, $name)
    {
        $this->validateName($name);
        return dirname($path) . '/' . $name;
    }

    public function node($path)
    {
        if ($path === '') {
            return new QuotaDirectory($this);
        }
        $physical = $this->readPath($path);
        if (!is_dir($physical)) {
            return new File($this, $path);
        }
        [$mount] = $this->split($path);
        return $mount === 'My Drive' ? new QuotaDirectory($this, $path) : new Directory($this, $path);
    }

    public function personalQuota()
    {
        // Use the same usage snapshot as the dashboard; uploads and scheduled scans update it.
        $profile = $this->drive->profile($this->user);
        $used = max(0, (int) $profile->used_bytes);
        $allowed = max(0, (int) $profile->quota_bytes);
        return [$used, max(0, $allowed - $used)];
    }

    public function children($path)
    {
        if ($path === '') {
            $nodes = [new QuotaDirectory($this, 'My Drive')];
            if ($this->media->isAvailableTo($this->user)) {
                $nodes[] = new Directory($this, 'Encore Media');
            }
            return $nodes;
        }
        $physical = $this->readPath($path);
        if (!is_dir($physical)) {
            throw new Exception\Conflict('Not a folder.');
        }
        $nodes = [];
        foreach (scandir($physical) as $name) {
            if ($name[0] === '.' || is_link($physical . DIRECTORY_SEPARATOR . $name)) {
                continue;
            }
            try {
                $nodes[] = $this->node($path . '/' . $name);
            } catch (Exception\Forbidden $exception) {
                // Ancestors of shared folders are visible, unrelated siblings are not.
            } catch (Exception\NotFound $exception) {
                // A file may have disappeared during the listing.
            }
        }
        return $nodes;
    }

    public function readPath($path)
    {
        [$mount, $relative] = $this->split($path);
        $physical = $this->physical($mount, $relative);
        if (!file_exists($physical)) {
            throw new Exception\NotFound('Storage item not found.');
        }
        if ($mount === 'Encore Media') {
            $allowed = is_dir($physical)
                ? $this->media->canTraverse($this->user, $relative)
                : $this->media->can($this->user, $relative, 'view');
            if (!$allowed) {
                throw new Exception\Forbidden('This item is not shared with you.');
            }
        }
        return $physical;
    }

    private function physical($mount, $relative)
    {
        if ($mount === 'My Drive') {
            $this->validatePersonalRoot();
        } elseif ($this->media->isPrivatePath($relative)) {
            throw new Exception\Forbidden('Personal storage is not part of Encore Media.');
        }
        $root = $mount === 'My Drive' ? $this->drive->root($this->user) : $this->media->root();
        $root = realpath($root);
        if ($root === false) {
            throw new Exception\ServiceUnavailable('Storage is unavailable.');
        }
        foreach ($mount === 'My Drive' ? ['.uploads', '.versions', '.trash'] : ['.trash'] as $internal) {
            if (is_link($root . DIRECTORY_SEPARATOR . $internal)) {
                throw new Exception\Forbidden('Invalid internal storage directory.');
            }
        }
        $path = $root;
        foreach ($relative === '' ? [] : explode('/', $relative) as $part) {
            $this->validateName($part);
            $path .= DIRECTORY_SEPARATOR . $part;
            if (is_link($path)) {
                throw new Exception\Forbidden('Symbolic links are not exposed through WebDAV.');
            }
            $real = realpath($path);
            if ($real !== false && $real !== $root && strpos($real, $root . DIRECTORY_SEPARATOR) !== 0) {
                throw new Exception\Forbidden('The path is outside the storage folder.');
            }
        }
        return $path;
    }

    private function validatePersonalRoot()
    {
        $profile = $this->drive->profile($this->user);
        $base = realpath(config('user_storage.local_root_path'));
        if ($base === false) { throw new Exception\ServiceUnavailable('The storage volume is not mounted.'); }
        $directory = (string) $profile->web_disk_directory;
        try {
            \App\Services\StorageLayout::assertPersonalDirectory($directory, $this->user->id);
        } catch (\RuntimeException $exception) {
            throw new Exception\Forbidden($exception->getMessage());
        }
        if ($directory === '' || $directory !== trim($directory, '/\\')) {
            throw new Exception\Forbidden('Invalid personal storage root.');
        }
        $candidate = $base;
        foreach (explode('/', $directory) as $part) {
            $this->validateName($part);
            $candidate .= DIRECTORY_SEPARATOR . $part;
            if (is_link($candidate)) { throw new Exception\Forbidden('Personal storage cannot use links.'); }
        }
        if (\App\Services\StorageLayout::sharesStorageRoot()) {
            if (\App\Services\StorageLayout::personalDirectory() === null) {
                throw new Exception\Forbidden('Root-level Encore Media requires a personal directory.');
            }
            return;
        }
        $mediaDirectory = config('user_storage.encore_media_directory');
        $media = preg_match('/^(?:[A-Za-z]:|[\\\\\/])/', $mediaDirectory)
            ? $mediaDirectory : $base . DIRECTORY_SEPARATOR . $mediaDirectory;
        $media = realpath($media);
        $personal = realpath($candidate) ?: $candidate;
        if ($media !== false) {
            $personal = str_replace('\\', '/', $personal);
            $media = str_replace('\\', '/', $media);
            if (DIRECTORY_SEPARATOR === '\\') { $personal = strtolower($personal); $media = strtolower($media); }
            if ($personal === $media || strpos($personal . '/', $media . '/') === 0 || strpos($media . '/', $personal . '/') === 0) {
                throw new Exception\Forbidden('Personal storage and shared media must have separate roots.');
            }
        }
    }

    public function assertWrite($path, $ability = 'edit')
    {
        [$mount, $relative] = $this->split($path);
        if ($relative === '') {
            throw new Exception\Forbidden('The mounted folders cannot be changed or locked.');
        }
        $profile = $this->drive->profile($this->user);
        if ($profile->status !== 'enabled') {
            throw new Exception\Forbidden('Storage access is disabled.');
        }
        if ($profile->web_disk_access === 'read_only' && ($mount === 'My Drive' || config('user_storage.driver') === 'native')) {
            throw new Exception\Forbidden('Web Disk access is read-only.');
        }
        if ($mount === 'Encore Media' && !$this->media->can($this->user, $relative, $ability)) {
            throw new Exception\Forbidden('The sharing permission does not allow this operation.');
        }
        return $this->physical($mount, $relative);
    }

    public function mkdir($path)
    {
        $target = $this->assertWrite($path);
        [$mount, $relative] = $this->split($path);
        $parent = dirname($relative) === '.' ? '' : dirname($relative);
        $this->assertParentEdit($mount, $parent);
        if (file_exists($target) || !is_dir(dirname($target))) {
            throw new Exception\Conflict('The destination exists or its parent is missing.');
        }
        if ($mount === 'Encore Media') {
            $this->media->createFolder($this->user, $parent, basename($relative));
        } else {
            $this->drive->createFolder($this->user, basename($relative), $this->personalItem($parent));
        }
    }

    private function assertParentEdit($mount, $parent)
    {
        if ($mount === 'Encore Media' && !$this->media->can($this->user, $parent, 'edit')) {
            throw new Exception\Forbidden('The destination folder is not writable.');
        }
    }

    public function put($path, $data)
    {
        $target = $this->assertWrite($path);
        [$mount, $relative] = $this->split($path);
        $parent = dirname($relative) === '.' ? '' : dirname($relative);
        $this->assertParentEdit($mount, $parent);
        if (!is_dir(dirname($target)) || is_dir($target)) {
            throw new Exception\Conflict('A file requires an existing parent folder.');
        }
        $settings = UserStorageSetting::first();
        $maximum = (int) ($settings ? $settings->max_upload_bytes : config('user_storage.max_upload_bytes'));
        if ($mount === 'My Drive') {
            $profile = $this->drive->profile($this->user);
            $used = $this->drive->refreshUsage($this->user);
            // Reserve physical headroom while staging, even when replacing a file.
            $maximum = min($maximum, max(0, $profile->quota_bytes - $used));
        }
        $blocked = array_filter(array_map('trim', explode(',', strtolower($settings ? (string) $settings->blocked_extensions : 'exe,bat,cmd,com,msi,ps1,sh'))));
        if (in_array(strtolower(pathinfo($relative, PATHINFO_EXTENSION)), $blocked, true)) {
            throw new Exception\Forbidden('This file type is blocked by the storage policy.');
        }

        // Stage in a hidden internal folder on the same filesystem, outside normal indexing.
        $root = $this->physical($mount, '');
        $staging = $root . DIRECTORY_SEPARATOR . ($mount === 'My Drive' ? '.uploads' : '.trash');
        if (is_link($staging)) { throw new Exception\Forbidden('Invalid staging directory.'); }
        if (!is_dir($staging) && !mkdir($staging, 0700, true) && !is_dir($staging)) {
            throw new Exception\InsufficientStorage('Cannot create staging directory.');
        }
        $temporary = tempnam($staging, 'dav-');
        if ($temporary === false) {
            throw new Exception\InsufficientStorage('Cannot stage the upload.');
        }
        $output = fopen($temporary, 'wb');
        $input = is_resource($data) ? $data : fopen('php://temp', 'w+b');
        if (!is_resource($data)) {
            fwrite($input, (string) $data);
            rewind($input);
        }
        try {
            $size = 0;
            while (!feof($input)) {
                $chunk = fread($input, 1024 * 1024);
                if ($chunk === false) {
                    throw new Exception\BadRequest('Cannot read upload data.');
                }
                $size += strlen($chunk);
                if ($size > $maximum) {
                    throw new Exception\InsufficientStorage('The upload exceeds the file-size limit.');
                }
                if (fwrite($output, $chunk) !== strlen($chunk)) {
                    throw new Exception\InsufficientStorage('Cannot write upload data.');
                }
            }
            fclose($output);
            $output = null;
            if ($mount === 'My Drive') {
                $profile = $this->drive->profile($this->user);
                $used = $this->drive->refreshUsage($this->user); // Includes the staged bytes.
                $oldSize = is_file($target) ? filesize($target) : 0;
                $versioning = $settings && $settings->versioning_enabled;
                if ($used - ($versioning ? 0 : $oldSize) > $profile->quota_bytes) {
                    throw new Exception\InsufficientStorage('Personal storage quota exceeded.');
                }
                if (is_file($target)) {
                    $this->drive->createVersion($this->user, $this->personalItem($relative));
                }
            }
            if (!rename($temporary, $target)) {
                throw new Exception\InsufficientStorage('Cannot save the uploaded file.');
            }
            clearstatcache(true, $target);
            $checksum = hash_file('sha256', $target);
            if ($mount === 'My Drive') {
                $item = $this->personalItem($relative);
                $item->update(['checksum' => $checksum]);
                $this->drive->refreshUsage($this->user);
                $this->drive->activity($this->user, $item, 'webdav_uploaded');
            } else {
                $this->drive->activity($this->user, null, 'webdav_media_uploaded', ['path' => $relative]);
            }
            return '"' . $checksum . '"';
        } finally {
            if (is_resource($output)) { fclose($output); }
            if (!is_resource($data) && is_resource($input)) { fclose($input); }
            if (is_file($temporary)) { unlink($temporary); }
        }
    }

    public function delete($path)
    {
        $this->assertWrite($path, 'delete');
        $this->readPath($path);
        [$mount, $relative] = $this->split($path);
        if ($mount === 'Encore Media') {
            $this->media->delete($this->user, $relative);
            $this->drive->activity($this->user, null, 'webdav_media_deleted', ['path' => $relative]);
        } else {
            $this->drive->trash($this->user, $this->personalItem($relative));
        }
    }

    public function checkTransfer($source, $destination, $move = true)
    {
        [$fromMount, $from] = $this->split($source);
        [$toMount, $to] = $this->split($destination);
        if ($from === '' || $to === '' || $fromMount !== $toMount
            || $source === $destination || strpos($destination . '/', $source . '/') === 0) {
            throw new Exception\Forbidden('Cannot transfer mounted roots, across mounts, or into the source folder.');
        }
        $sourcePath = $this->readPath($source);
        $destinationPath = $this->assertWrite($destination);
        if (is_file($sourcePath)) {
            $settings = UserStorageSetting::first();
            $blocked = array_filter(array_map('trim', explode(',', strtolower($settings ? (string) $settings->blocked_extensions : 'exe,bat,cmd,com,msi,ps1,sh'))));
            if (in_array(strtolower(pathinfo($to, PATHINFO_EXTENSION)), $blocked, true)) {
                throw new Exception\Forbidden('This destination file type is blocked.');
            }
        }
        if ($move) {
            $this->assertWrite($source, 'delete');
            $this->assertWrite($source, 'edit');
        } elseif ($fromMount === 'Encore Media' && !$this->media->can($this->user, $from, 'view')) {
            throw new Exception\Forbidden('Copying a shared folder requires access to the entire folder.');
        }
        $parent = dirname($to) === '.' ? '' : dirname($to);
        $this->assertParentEdit($toMount, $parent);
        if (!is_dir(dirname($destinationPath))) {
            throw new Exception\Conflict('Destination parent does not exist.');
        }
        // Sabre deletes overwrite targets before moving. Reject before any destructive step.
        if (file_exists($destinationPath)) {
            throw new Exception\PreconditionFailed('Destination exists. Use PUT to replace file contents.');
        }
    }

    public function copy($source, $destination, $depth)
    {
        $this->checkTransfer($source, $destination, false);
        [$mount] = $this->split($source);
        $settings = UserStorageSetting::first();
        $maximum = (int) ($settings ? $settings->max_upload_bytes : config('user_storage.max_upload_bytes'));
        $blocked = array_filter(array_map('trim', explode(',', strtolower($settings ? (string) $settings->blocked_extensions : 'exe,bat,cmd,com,msi,ps1,sh'))));
        $size = $this->preflightCopy($source, $destination, $depth, $maximum, $blocked);

        if ($mount === 'My Drive' && $size > $this->drive->profile($this->user)->quota_bytes - $this->drive->refreshUsage($this->user)) {
            throw new Exception\InsufficientStorage('Personal storage quota exceeded.');
        }

        $this->copyNode($source, $destination, $depth);
    }

    private function preflightCopy($source, $destination, $depth, $maximum, array $blocked)
    {
        $physical = $this->readPath($source);
        $this->assertWrite($destination);
        if (!is_dir($physical)) {
            $size = filesize($physical);
            if ($size === false || $size > $maximum) {
                throw new Exception\InsufficientStorage('A file exceeds the configured file-size limit.');
            }
            if (in_array(strtolower(pathinfo($destination, PATHINFO_EXTENSION)), $blocked, true)) {
                throw new Exception\Forbidden('A destination file type is blocked.');
            }
            return $size;
        }
        if ($depth === 0) {
            return 0;
        }

        $size = 0;
        foreach ($this->copyChildren($physical) as $name) {
            $size += $this->preflightCopy($source . '/' . $name, $destination . '/' . $name, $depth, $maximum, $blocked);
        }
        return $size;
    }

    private function copyChildren($physical)
    {
        $names = scandir($physical);
        if ($names === false) {
            throw new Exception\Forbidden('Cannot read source folder.');
        }
        return array_filter($names, function ($name) use ($physical) {
            if ($name === '.' || $name === '..') {
                return false;
            }
            if ($name[0] === '.' || is_link($physical . DIRECTORY_SEPARATOR . $name)) {
                throw new Exception\Forbidden('A folder containing hidden or linked items cannot be copied through WebDAV.');
            }
            $this->validateName($name);
            return true;
        });
    }

    private function copyNode($source, $destination, $depth)
    {
        $physical = $this->readPath($source);
        if (is_dir($physical)) {
            $this->mkdir($destination);
            if ($depth !== 0) {
                foreach ($this->copyChildren($physical) as $name) {
                    $this->copyNode($source . '/' . $name, $destination . '/' . $name, $depth);
                }
            }
            return;
        }

        $stream = fopen($physical, 'rb');
        if ($stream === false) {
            throw new Exception\Forbidden('Cannot read source file.');
        }
        try {
            $this->put($destination, $stream);
        } finally {
            fclose($stream);
        }
    }

    public function move($source, $destination)
    {
        $this->checkTransfer($source, $destination);
        [$mount, $from] = $this->split($source);
        [, $to] = $this->split($destination);
        $sourcePath = $this->readPath($source);
        $target = $this->assertWrite($destination);
        $item = $mount === 'My Drive' ? $this->personalItem($from) : null;
        $parentPath = dirname($to) === '.' ? '' : dirname($to);
        $parent = $mount === 'My Drive' ? $this->personalItem($parentPath) : null;
        if (!rename($sourcePath, $target)) {
            throw new Exception\Forbidden('Cannot move this item.');
        }
        try {
            DB::transaction(function () use ($mount, $from, $to, $item, $parent) {
                if ($mount === 'Encore Media') {
                    $records = EncoreMediaPermission::all();
                } else {
                    $records = UserStorageItem::where('owner_id', $this->user->id)->whereNull('trashed_at')->get();
                }
                // Literal prefix comparison avoids SQL LIKE wildcard collisions in file names.
                foreach ($records as $record) {
                    if ($record->relative_path !== $from && strpos($record->relative_path, $from . '/') !== 0) { continue; }
                    $newPath = $to . substr($record->relative_path, strlen($from));
                    $values = ['relative_path' => $newPath];
                    if ($mount === 'Encore Media') {
                        $values['path_hash'] = hash('sha256', $newPath);
                    } elseif ($record->id === $item->id) {
                        $values += ['name' => basename($to), 'parent_id' => $parent ? $parent->id : null,
                            'extension' => $record->is_directory ? null : strtolower(pathinfo($to, PATHINFO_EXTENSION))];
                    }
                    $record->update($values);
                }
            });
        } catch (\Throwable $exception) {
            rename($target, $sourcePath);
            throw $exception;
        }
        $this->drive->activity($this->user, $item, 'webdav_moved', ['from' => $source, 'to' => $destination]);
    }

    private function personalItem($relative)
    {
        if ($relative === '') { return null; }
        $this->drive->syncTree($this->user);
        $item = UserStorageItem::where('owner_id', $this->user->id)
            ->where('relative_path', $relative)->whereNull('trashed_at')->first();
        if (!$item) { throw new Exception\NotFound('Personal storage item not found.'); }
        return $item;
    }
}
