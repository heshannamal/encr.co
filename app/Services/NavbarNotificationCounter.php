<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Notification;
use Illuminate\Support\Facades\Cache;

/**
 * Unread notifications for one authenticated user only.
 * No active-viewer registry or database-wide scheduled scans.
 */
final class NavbarNotificationCounter
{
    private function key(int $userId): string
    {
        return "navbar:notifications:unread:user:{$userId}";
    }

    /** Lazily counts and caches this user's notifications for one minute. */
    public function unread(int $userId): int
    {
        if ($userId < 1) {
            return 0;
        }

        return (int) Cache::remember($this->key($userId), now()->addSeconds(60), function () use ($userId): int {
            return Notification::query()
                ->where('user_id', $userId)
                ->where('is_read', 0)
                ->count();
        });
    }

    /** Force an immediate count refresh for one user (e.g., after marking read). */
    public function refreshForUser(int $userId): int
    {
        if ($userId < 1) {
            return 0;
        }

        $count = Notification::query()
            ->where('user_id', $userId)
            ->where('is_read', 0)
            ->count();

        Cache::put($this->key($userId), $count, now()->addSeconds(60));

        return $count;
    }

    /** Call after notification read/unread/delete/creation to update on next read. */
    public function forgetForUser(int $userId): void
    {
        if ($userId > 0) {
            Cache::forget($this->key($userId));
        }
    }
}
