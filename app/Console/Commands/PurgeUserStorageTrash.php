<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\UserStorageItem;
use App\Models\UserStorageSetting;
use App\Services\UserDriveService;
use Illuminate\Console\Command;
use Throwable;

class PurgeUserStorageTrash extends Command
{
    protected $signature = 'storage:purge-trash';
    protected $description = 'Permanently remove Encore Cloud trash after the configured retention period.';

    public function handle(UserDriveService $drive)
    {
        $settings = UserStorageSetting::first();
        $days = $settings ? $settings->trash_retention_days : 30;
        $items = UserStorageItem::whereNull('parent_id')
            ->whereNotNull('trashed_at')
            ->where('trashed_at', '<=', now()->subDays($days))
            ->get();

        $purgedUploads = $drive->purgeExpiredUploads();
        $this->info('Removed ' . $purgedUploads . ' expired upload sessions.');

        foreach ($items as $item) {
            $user = User::find($item->owner_id);
            if (!$user) {
                continue;
            }

            try {
                $drive->deletePermanently($user, $item);
            } catch (Throwable $exception) {
                $this->error('Item ' . $item->id . ': ' . $exception->getMessage());
            }
        }

        return 0;
    }
}
