<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\NavbarMailCounter;
use App\Services\NavbarNotificationCounter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Throwable;

final class NavbarCachedCountsController extends Controller
{
    public function __invoke(
        Request $request,
        NavbarNotificationCounter $notifications,
        NavbarMailCounter $mail
    ): JsonResponse {
        $userId = (int) $request->user()?->id;
        abort_unless($userId > 0, 401);

        return response()->json(
            $this->counts($request, $userId, $notifications, $mail)
        )->header('Cache-Control', 'private, no-store');
    }

    public function refreshCounts(
        Request $request,
        NavbarNotificationCounter $notifications,
        NavbarMailCounter $mail
    ): JsonResponse {
        $userId = (int) $request->user()?->id;
        abort_unless($userId > 0, 401);

        try {
            Cache::forget("navbar:notifications:unread:user:{$userId}");
            Cache::forget("navbar:emails:unread:user:{$userId}");

            $counts = $this->counts($request, $userId, $notifications, $mail);

            return response()->json([
                'status' => 'success',
                ...$counts,
            ])->header('Cache-Control', 'private, no-store');
        } catch (Throwable $e) {
            Log::error('Navbar counts refresh failed', [
                'user_id' => $userId,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'status' => 'failed',
                'message' => $e->getMessage(),
            ], 500)->header('Cache-Control', 'private, no-store');
        }
    }

    private function counts(
        Request $request,
        int $userId,
        NavbarNotificationCounter $notifications,
        NavbarMailCounter $mail
    ): array {
        $notificationCount = $notifications->unread($userId);
        $emailCount = null;

        if (
            $request->session()->get('azure_access_token') ||
            $request->session()->get('azure_refresh_token')
        ) {
            $emailCount = app(EmailController::class)
                ->cachedUnreadEmailCount($userId, $mail);
        }

        return [
            'emails_unread' => $emailCount,
            'notifications_unread' => $notificationCount,
        ];
    }
}
