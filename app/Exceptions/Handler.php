<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array
     */
    protected $dontFlash = [
        'password',
        'password_confirmation',
        'otp_code',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function render($request, \Throwable $exception)
    {
        if ($request->is('s/*', 'storage-share/*') && !($exception instanceof \Illuminate\Validation\ValidationException)
            && !$request->expectsJson()) {
            $status = $exception instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface
                ? $exception->getStatusCode() : 503;
            if ($exception instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) $status = 404;
            if ($exception instanceof \Illuminate\Session\TokenMismatchException) $status = 419;
            if ($exception instanceof \Illuminate\Auth\Access\AuthorizationException) $status = 403;
            if ($status >= 400) {
                return response()->view('pages.user_storage.share_unavailable', [], $status)
                    ->header('Cache-Control', 'private, no-store')
                    ->header('Referrer-Policy', 'no-referrer')
                    ->header('X-Frame-Options', 'DENY')
                    ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
            }
        }
        return parent::render($request, $exception);
    }

    public function register()
    {
        //
    }
}
