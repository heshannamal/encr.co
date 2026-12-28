<?php

namespace App\Console\Commands;

use App\Models\UserStorageAdminLog;
use App\Models\UserStorageProfile;
use App\Models\UserStorageSetting;
use App\Services\UserStorageUsageService;
use Illuminate\Console\Command;
use Throwable;

class RecalculateUserStorageUsage extends Command
{
    protected $signature = 'storage:recalculate-usage {--user= : Recalculate only one EC user ID}';
    protected $description = 'Recalculate Enco Cloud user storage usage and record quota warnings.';

    public function handle(UserStorageUsageService $usage)
    {
        $settings = UserStorageSetting::first();
        if (!$settings) {
            $this->warn('Storage settings have not been initialized.');
            return 0;
        }

        $profiles = UserStorageProfile::where('status', 'enabled');

        if ($this->option('user')) {
            $profiles->where('user_id', (int) $this->option('user'));
        }

        $updated = 0;
        $failed = 0;

        $profiles->orderBy('id')->chunkById(100, function ($items) use ($usage, $settings, &$updated, &$failed) {
            foreach ($items as $profile) {
                try {
                    $oldPercent = $profile->usage_percent;
                    $usedBytes = $usage->calculate($profile->web_disk_directory, $profile->user_id);

                    $profile->update([
                        'used_bytes' => $usedBytes,
                        'last_usage_scan_at' => now(),
                        'last_error' => null,
                    ]);

                    $newPercent = $profile->fresh()->usage_percent;
                    $this->recordThresholdCrossing($profile, $settings, $oldPercent, $newPercent);
                    $updated++;
                } catch (Throwable $exception) {
                    $profile->update(['last_error' => $exception->getMessage()]);
                    $failed++;
                }
            }
        });

        $this->info('Storage usage updated for ' . $updated . ' profile(s).');

        if ($failed > 0) {
            $this->warn($failed . ' profile(s) could not be scanned.');
        }

        return $failed > 0 ? 1 : 0;
    }

    private function recordThresholdCrossing(UserStorageProfile $profile, UserStorageSetting $settings, $oldPercent, $newPercent)
    {
        $thresholds = [
            $settings->warning_threshold_one,
            $settings->warning_threshold_two,
            $settings->warning_threshold_three,
        ];

        foreach ($thresholds as $threshold) {
            if ($oldPercent < $threshold && $newPercent >= $threshold) {
                UserStorageAdminLog::create([
                    'admin_user_id' => 1,
                    'target_user_id' => $profile->user_id,
                    'action' => 'quota_warning',
                    'description' => 'Storage usage reached ' . $threshold . '%.',
                    'metadata' => [
                        'threshold' => $threshold,
                        'used_bytes' => $profile->used_bytes,
                        'quota_bytes' => $profile->quota_bytes,
                    ],
                    'created_at' => now(),
                ]);
            }
        }
    }
}
