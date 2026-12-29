<?php

namespace App\Http\Middleware;

use Closure;

class StorageShareBoundary
{
    public function handle($request, Closure $next)
    {
        config(['user_storage.portal_database_connection' => config('database.default')]);
        $host = parse_url((string) config('user_storage.share_url'), PHP_URL_HOST);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $dedicated = defined('ENCORE_STORAGE_PORTAL') || ($host && $host !== $appHost
            && strcasecmp($request->getHost(), $host) === 0);
        $portal = $request->is('s/*', 'storage-share/*');
        if ($dedicated && !$portal) {
            return response('Encore Cloud — open a shared link to continue.', $request->is('/') ? 200 : 404)
                ->header('Cache-Control', 'no-store');
        }
        if (!$portal) {
            return $next($request);
        }

        if (parse_url((string) config('user_storage.share_url'), PHP_URL_SCHEME) === 'https' && !$request->isSecure()) {
            return response('HTTPS is required for Encore Cloud sharing.', 403)->header('Cache-Control', 'no-store');
        }

        // No employee login or cross-subdomain session cookie is needed here.
        config([
            'app.debug' => false,
            'session.cookie' => 'encore_storage_share_session',
            'session.domain' => null,
            'session.path' => '/',
            'session.secure' => $request->isSecure() || parse_url((string) config('user_storage.share_url'), PHP_URL_SCHEME) === 'https',
            'session.http_only' => true,
            'session.same_site' => 'lax',
        ]);
        $response = $next($request);
        $response->headers->remove('Access-Control-Allow-Origin');
        $response->headers->remove('Access-Control-Allow-Credentials');
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', $request->is('s/*/preview', 's/*/preview/*') ? 'SAMEORIGIN' : 'DENY');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        if (strpos((string) $response->headers->get('Content-Type'), 'text/html') !== false
            && !$request->is('s/*/preview', 's/*/preview/*')) {
            $response->headers->set('Content-Security-Policy', "default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
        }
        return $response;
    }
}
