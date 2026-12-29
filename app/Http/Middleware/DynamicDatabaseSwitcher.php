<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Cache;

class DynamicDatabaseSwitcher
{
    public function handle($request, Closure $next)
    {
        // External tokens and Web Disk credentials refer to this deployment's configured DB.
        // Do not allow the global admin database selector to change their tenant.
        if ($request->is('s/*', 'storage-share/*', 'web-disk', 'web-disk/*')) {
            return $next($request);
        }
        if (Cache::has('selected_db')) {
            switchDatabaseConnection(Cache::get('selected_db'));
        }

        return $next($request);
    }
}

