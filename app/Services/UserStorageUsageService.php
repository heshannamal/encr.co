<?php

namespace App\Services;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

class UserStorageUsageService
{
    public function calculate($relativeDirectory, $userId = null)
    {
        $root = rtrim(config('user_storage.local_root_path'), DIRECTORY_SEPARATOR);
        if (config('user_storage.driver') === 'native' && !is_dir($root)) {
            throw new RuntimeException('The configured storage root does not exist. Check the storage volume.');
        }
        if (config('user_storage.driver') === 'native') {
            StorageLayout::assertPersonalDirectory($relativeDirectory, $userId);
            StorageLayout::physicalDirectory($relativeDirectory);
        }
        $relativeDirectory = trim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativeDirectory), DIRECTORY_SEPARATOR);

        if ($relativeDirectory === '' || strpos($relativeDirectory, '..') !== false) {
            throw new RuntimeException('Invalid storage directory.');
        }

        $path = $root . DIRECTORY_SEPARATOR . $relativeDirectory;

        if (!is_dir($path)) {
            if (StorageLayout::personalDirectory() !== null && $userId && \App\Models\UserStorageItem::where('owner_id', $userId)->exists()) {
                throw new RuntimeException('The saved personal directory is missing. Restore or relocate it before scanning.');
            }
            return 0;
        }

        $bytes = 0;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && !$file->isLink()) {
                $bytes += $file->getSize();
            }
        }

        return $bytes;
    }

    public function serverCapacity()
    {
        $path = config('user_storage.local_root_path');

        if (!is_dir($path)) {
            return ['total' => null, 'free' => null, 'used' => null];
        }

        $total = @disk_total_space($path);
        $free = @disk_free_space($path);

        return [
            'total' => $total !== false ? (int) $total : null,
            'free' => $free !== false ? (int) $free : null,
            'used' => ($total !== false && $free !== false) ? (int) ($total - $free) : null,
        ];
    }
}
