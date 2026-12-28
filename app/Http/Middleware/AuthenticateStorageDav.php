<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\UserDriveService;
use Closure;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthenticateStorageDav
{
    public function handle($request, Closure $next)
    {
        if (!config('user_storage.dav.enabled')) {
            return response('Not found.', 404);
        }
        if (!$request->isSecure() && !config('user_storage.dav.allow_http')) {
            return response('WebDAV requires HTTPS.', 403);
        }

        // No browser session or globally selected database: DAV uses this deployment's DB.
        $key = 'storage-dav-login:' . hash('sha256', $request->ip());
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return response('Too many failed sign-in attempts.', 429)
                ->header('Retry-After', RateLimiter::availableIn($key));
        }
        $email = $request->getUser();
        $password = $request->getPassword();
        // FastCGI may forward Authorization without populating PHP_AUTH_USER.
        if ($email === null && preg_match('/^Basic\s+(.+)$/i', (string) $request->header('Authorization'), $match)) {
            $decoded = base64_decode($match[1], true);
            if ($decoded !== false && strpos($decoded, ':') !== false) {
                [$email, $password] = explode(':', $decoded, 2);
            }
        }
        $user = $email ? User::where('email', $email)->where('active', 1)->first() : null;
        if (!$user || !$password || !Hash::check($password, $user->getAuthPassword())) {
            if ($email !== null) {
                RateLimiter::hit($key, 60);
            }
            return response('Encore Cloud credentials required.', 401)
                ->header('WWW-Authenticate', 'Basic realm="Encore Cloud Storage", charset="UTF-8"');
        }
        RateLimiter::clear($key);
        if ((int) $user->id !== 1 && !$user->can('view file storage')) {
            return response('Storage access is not permitted.', 403);
        }
        $drive = app(UserDriveService::class);
        $profile = $drive->profile($user);
        if ($profile->status !== 'enabled') {
            return response('Storage access is disabled.', 403);
        }
        // A missing personal directory should be created on the first authorized DAV access.
        // Leave shared media available when a saved personal folder needs relocation.
        $drive->ensurePersonalFolderOnAccess($user);
        $request->setUserResolver(function () use ($user) { return $user; });

        return $next($request);
    }
}
