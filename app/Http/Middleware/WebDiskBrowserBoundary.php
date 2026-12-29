<?php

namespace App\Http\Middleware;

use Closure;

class WebDiskBrowserBoundary
{
    public function handle($request, Closure $next)
    {
        if (!$request->is('web-disk', 'web-disk/*')) {
            return $next($request);
        }

        if (config('user_storage.driver') !== 'native' || !config('user_storage.dav.enabled')
            || !class_exists(\Sabre\DAV\Server::class)) {
            return response('Web Disk is unavailable. Contact your administrator.', 503)
                ->header('Cache-Control', 'no-store');
        }
        if (!$request->isSecure() && !config('user_storage.dav.allow_http')) {
            return response('Web Disk requires HTTPS.', 403)->header('Cache-Control', 'no-store');
        }

        // Never use the employee or public-sharing session for Web Disk credentials.
        config([
            'app.debug' => false,
            'session.cookie' => 'encore_web_disk_session',
            'session.domain' => null,
            'session.path' => rtrim($request->getBaseUrl(), '/') . '/web-disk',
            'session.secure' => $request->isSecure(),
            'session.http_only' => true,
            'session.same_site' => 'lax',
            'session.lifetime' => 60,
            'session.expire_on_close' => true,
            'session.encrypt' => true,
        ]);

        $nonce = base64_encode(random_bytes(24));
        $request->attributes->set('web_disk_nonce', $nonce);
        $response = $next($request);
        $response->headers->remove('Access-Control-Allow-Origin');
        $response->headers->remove('Access-Control-Allow-Credentials');
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $response->headers->set('X-Frame-Options', $request->is('web-disk/preview') ? 'SAMEORIGIN' : 'DENY');
        if (!$request->is('web-disk/preview')) {
            $response->headers->set('Content-Security-Policy', "default-src 'none'; script-src 'nonce-{$nonce}'; style-src 'nonce-{$nonce}'; img-src 'self' data:; connect-src 'self'; frame-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
        }
        return $response;
    }
}
