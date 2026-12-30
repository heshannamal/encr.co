<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\UserStorageItem;
use App\Models\UserStorageProfile;
use App\Models\UserStorageSetting;
use App\Services\StorageLayout;
use App\Services\UserDriveService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/** Explicit, maintenance-only migration of a verified personal folder. */
class RelocatePersonalStorage extends Command
{
    protected $signature = 'storage:relocate-personal {user : EC user ID} {--source= : Verified existing relative directory} {--apply : Move the folder and update the profile}';
    protected $description = 'Preview or relocate a personal directory into the configured named layout without merging or deleting files.';

    public function handle(UserDriveService $drive)
    {
        $moved = false;
        try {
            $directory = StorageLayout::personalDirectory();
            if ($directory === null) {
                throw new RuntimeException('Configure native storage and USER_STORAGE_PERSONAL_DIRECTORY first.');
            }

            $user = User::findOrFail((int) $this->argument('user'));
            $settings = UserStorageSetting::first();
            $profile = UserStorageProfile::where('user_id', $user->id)->first();
            $existing = $profile ? (string) $profile->web_disk_directory : '';
            $target = StorageLayout::defaultDirectory($user, $settings ? $settings->base_directory : config('user_storage.base_directory'));
            if ($existing !== '') {
                try {
                    StorageLayout::assertPersonalDirectory($existing, $user->id);
                    $target = $existing; // A changed display name must not rename an existing folder.
                } catch (RuntimeException $exception) {
                    // The operator is explicitly relocating a legacy profile.
                }
            }

            $source = (string) ($this->option('source') ?: $existing);
            if ($source === '') {
                throw new RuntimeException('Specify the verified existing relative folder with --source, or enable storage for a new empty account.');
            }

            $sourcePath = StorageLayout::physicalDirectory($source);
            $targetPath = StorageLayout::physicalDirectory($target);
            StorageLayout::assertPersonalDirectory($target, $user->id);

            // Only the user's recorded legacy location or a direct child of the private directory.
            $privateChild = dirname($source) === $directory;
            $legacy = $source === $existing && preg_match('/\/users\/user-' . (int) $user->id . '$/D', $source);
            if (!$privateChild && !$legacy) {
                throw new RuntimeException('Source must be the recorded legacy user directory or a direct child of the configured private directory.');
            }
            if ($privateChild && preg_match('/-(\d+)$/D', basename($source), $match) && (int) $match[1] !== (int) $user->id) {
                throw new RuntimeException('The source folder belongs to a different user ID.');
            }
            if ($existing !== '' && $existing !== $source && is_dir(StorageLayout::physicalDirectory($existing))) {
                throw new RuntimeException('The saved directory still exists. Refusing to merge or abandon it.');
            }
            if (!is_dir($sourcePath)) {
                throw new RuntimeException('The source directory is missing. Copy the verified existing data into the mounted storage first.');
            }
            if ($sourcePath !== $targetPath && (file_exists($targetPath) || is_link($targetPath))) {
                throw new RuntimeException('The target already exists; refusing to overwrite or merge directories.');
            }

            foreach (UserStorageProfile::where('user_id', '<>', $user->id)->pluck('web_disk_directory') as $other) {
                $other = strtolower(trim(str_replace('\\', '/', (string) $other), '/'));
                if ($other === '') {
                    continue;
                }
                foreach ([$source, $target] as $candidate) {
                    $candidate = strtolower($candidate);
                    if ($candidate === $other || strpos($candidate . '/', $other . '/') === 0 || strpos($other . '/', $candidate . '/') === 0) {
                        throw new RuntimeException('A source or destination overlaps another user storage profile.');
                    }
                }
            }

            // Avoid reconciling an unrelated empty tree over the existing file index.
            foreach (UserStorageItem::where('owner_id', $user->id)->cursor() as $item) {
                $candidate = $source . '/' . $item->relative_path;
                if (!file_exists(StorageLayout::physicalDirectory($candidate))) {
                    throw new RuntimeException('Indexed item is missing from the source: ' . $item->relative_path . '. Verify the migration data before continuing.');
                }
            }

            $this->info('User: ' . $user->id . ' (' . $user->name . ')');
            $this->line('Source: ' . $sourcePath);
            $this->line('Target: ' . $targetPath);
            if (!$this->option('apply')) {
                $this->info('Preview only. No directories or records changed.');
                return 0;
            }

            if ($profile && $profile->hasManagedEncorediskAccount()) {
                throw new RuntimeException('Revoke and verify the Encoredisk account before changing its physical directory.');
            }

            if (!$this->laravel->isDownForMaintenance()) {
                throw new RuntimeException('Put Laravel in maintenance mode and pause storage jobs/desktop clients before applying.');
            }
            if (!is_dir(dirname($targetPath)) && !mkdir(dirname($targetPath), 0750, true) && !is_dir(dirname($targetPath))) {
                throw new RuntimeException('Cannot create the personal directory parent.');
            }
            DB::transaction(function () use ($user, $sourcePath, $targetPath, $target, $drive, &$moved) {
                if ($sourcePath !== $targetPath) {
                    if (file_exists($targetPath) || is_link($targetPath) || !rename($sourcePath, $targetPath)) {
                        throw new RuntimeException('Unable to relocate the directory without overwriting existing data.');
                    }
                    $moved = true;
                }
                $profile = $drive->profile($user);
                $profile->update(['web_disk_directory' => $target, 'last_error' => null]);
            });
            $this->info('Personal storage path updated; metadata and existing permissions retained.');
            return 0;
        } catch (Throwable $exception) {
            if ($moved && !file_exists($sourcePath) && !@rename($targetPath, $sourcePath)) {
                $this->error('Could not roll back the filesystem move. Keep maintenance mode enabled and restore the recorded source/target before continuing.');
            }
            $this->error($exception->getMessage());
            return 1;
        }
    }
}
