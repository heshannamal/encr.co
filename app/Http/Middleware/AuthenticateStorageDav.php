<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\NativeWebDiskService;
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

        // Only a real top-level HTML browser navigation to the DAV root is
        // redirected to regular Encore Cloud. All DAV verbs and file requests stay unchanged.
        if (config('user_storage.driver') === 'native' && $request->isMethod('GET')
            && trim($request->path(), '/') === 'dav'
            && $request->header('Sec-Fetch-Mode') === 'navigate'
            && strpos((string) $request->header('Accept'), 'text/html') !== false) {
            return new \Illuminate\Http\RedirectResponse(rtrim($request->getBaseUrl(), '/') . '/user-storage', 302, ['Cache-Control' => 'no-store']);
        }

        // No browser session or globally selected database: DAV uses this deployment's DB.
        $key = 'storage-dav-login:' . hash('sha256', $request->ip());
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return response('Too many failed sign-in attempts.', 429)
                ->header('Retry-After', RateLimiter::availableIn($key));
        }
        $username = $request->getUser();
        $password = $request->getPassword();
        // FastCGI may forward Authorization without populating PHP_AUTH_USER.
        if ($username === null && preg_match('/^Basic\s+(.+)$/i', (string) $request->header('Authorization'), $match)) {
            $decoded = base64_decode($match[1], true);
            if ($decoded !== false && strpos($decoded, ':') !== false) {
                [$username, $password] = explode(':', $decoded, 2);
            }
        }
        $native = config('user_storage.driver') === 'native';
        $account = null;
        $user = null;
        if ($native) {
            $account = app(NativeWebDiskService::class)->authenticate($username, $password);
            if ($account) {
                $user = User::where('id', $account->user_id)->where('active', 1)->first();
            }
        } elseif ($username && $password) {
            // Preserve the authentication behavior of legacy cPanel deployments.
            $candidate = User::where('email', $username)->where('active', 1)->first();
            if ($candidate && Hash::check($password, $candidate->getAuthPassword())) {
                $user = $candidate;
            }
        }

        if (!$user) {
            if ($username !== null) {
                RateLimiter::hit($key, 60);
            }
            return response($native ? 'Web Disk credentials required.' : 'Encore Cloud credentials required.', 401)
                ->header('WWW-Authenticate', 'Basic realm="Encore Cloud Storage", charset="UTF-8"');
        }
        RateLimiter::clear($key);
        if ((int) $user->id !== 1 && !$user->can('view file storage')) {
            return response('Storage access is not permitted.', 403);
        }
        $drive = app(UserDriveService::class);
        $profile = $account ?: $drive->profile($user);
        if ($profile->status !== 'enabled') {
            return response('Storage access is disabled.', 403);
        }
        if ($account) {
            app(NativeWebDiskService::class)->recordConnection($account);
        }
        // A missing personal directory should be created on the first authorized DAV access.
        // Leave shared media available when a saved personal folder needs relocation.
        $drive->ensurePersonalFolderOnAccess($user);
        $request->setUserResolver(function () use ($user) { return $user; });

        return $next($request);
    }
}
