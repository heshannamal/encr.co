<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\UserStorageProfile;
use App\Services\EncorediskAccountService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class ReconcileEncorediskAccounts extends Command
{
    protected $signature = 'storage:reconcile-encoredisk';
    protected $description = 'Reconcile external Web Disk access when EC users or storage profiles are disabled.';

    public function handle(EncorediskAccountService $service)
    {
        if (!config('user_storage.encoredisk.database_name') || config('user_storage.driver') !== 'native'
            || DB::connection()->getDatabaseName() !== config('user_storage.encoredisk.database_name')) {
            return 0;
        }
        $failed = false;
        UserStorageProfile::whereNotNull('encoredisk_account')->chunkById(50, function ($profiles) use ($service, &$failed) {
            foreach ($profiles as $profile) {
                $user = User::find($profile->user_id);
                // A deleted EC user still has a saved profile/binding to revoke.
                if (!$user) {
                    $user = new User();
                    $user->id = $profile->user_id;
                    $user->active = false;
                }
                try {
                    $result = $service->syncAccess($user);
                    if (isset($result['remote_warning'])) {
                        $failed = true;
                        $this->warn('Encoredisk access needs attention for user ID ' . $profile->user_id . '.');
                    }
                } catch (Throwable $exception) {
                    $failed = true;
                    $this->warn('Unable to reconcile Encoredisk for user ID ' . $profile->user_id . '.');
                }
            }
        });
        return $failed ? 1 : 0;
    }
}
