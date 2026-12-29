<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TrimStrings as Middleware;

class TrimStrings extends Middleware
{
    /**
     * The names of the attributes that should not be trimmed.
     *
     * @var array
     */
    public function handle($request, \Closure $next)
    {
        // DAV paths and browser filenames are literal; the storage validator
        // must reject invalid whitespace rather than silently rename it.
        if ($request->is('web-disk', 'web-disk/*')) {
            return $next($request);
        }
        return parent::handle($request, $next);
    }

    protected $except = [
        'password',
        'password_confirmation',
    ];
}
