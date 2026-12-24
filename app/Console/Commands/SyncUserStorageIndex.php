<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\UserStorageProfile;
use App\Services\UserDriveService;
use Illuminate\Console\Command;
use Throwable;

class SyncUserStorageIndex extends Command
{
    protected $signature = 'storage:sync-index {--user=}';
    protected $description = 'Reconcile Encore Cloud metadata with files changed through Web Disk.';

    public function handle(UserDriveService $drive)
    {
        $query = UserStorageProfile::where('status', 'enabled');
        if ($this->option('user')) {
            $query->where('user_id', $this->option('user'));
        }

        foreach ($query->get() as $profile) {
            $user = User::find($profile->user_id);
            if (!$user) {
                continue;
            }

            try {
                $drive->syncTree($user);
                $this->info('Synced storage for user ' . $user->id . '.');
            } catch (Throwable $exception) {
                $profile->update(['last_error' => $exception->getMessage()]);
                $this->error('User ' . $user->id . ': ' . $exception->getMessage());
            }
        }

        return 0;
    }
}
