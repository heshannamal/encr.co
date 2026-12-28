<?php

namespace App\Console\Commands;

use App\Services\NavbarMailCounter;
use App\Services\NavbarNotificationCounter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class RefreshNavbarCounts extends Command
{
    protected $signature = 'navbar:refresh-counts';
    protected $description = 'Update cached navbar email and notification counts';

    public function handle(NavbarMailCounter $mail, NavbarNotificationCounter $notifications): int
    {
        try {
            $notificationUsers = $notifications->refreshAll();
        } catch (\Throwable $e) {
            Log::error('Navbar notification cache refresh failed', ['message' => $e->getMessage()]);
            $this->error('Notification refresh failed: '.$e->getMessage());
            return 1;
        }

        $email = $mail->refreshAll();
        $this->info(sprintf(
            'Navbar counts: notification users=%d, mail updated=%d, mail failed=%d, active mail users=%d',
            $notificationUsers, $email['updated'], $email['failed'], $email['active']
        ));

        return $email['failed'] > 0 ? 1 : 0;
    }
}
