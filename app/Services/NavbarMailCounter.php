<?php

declare(strict_types=1);

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Only caches the logged-in user's email unread count.
 * EmailController remains the source of Microsoft Graph data and session tokens.
 * No credential registry, token replication, or Graph calls in this class.
 */
final class NavbarMailCounter
{
    private function key(int $userId): string
    {
        return "navbar:email:unread:user:{$userId}";
    }

    /**
     * Resolver is called at most once per minute per user (in normal cache use).
     * A null result is cached inside an array to avoid repeated failing Graph calls.
     */
    public function remember(int $userId, Closure $resolver): ?int
    {
        if ($userId < 1) {
            return null;
        }

        $cached = Cache::remember($this->key($userId), now()->addSeconds(60), function () use ($resolver): array {
            $count = $resolver();
            return ['count' => is_numeric($count) ? max(0, (int) $count) : null];
        });

        return is_array($cached) && is_numeric($cached['count'] ?? null)
            ? (int) $cached['count']
            : null;
    }

    public function forgetForUser(int $userId): void
    {
        if ($userId > 0) {
            Cache::forget($this->key($userId));
        }
    }
}
