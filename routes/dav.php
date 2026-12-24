<?php

use App\Http\Controllers\StorageDavController;
use App\Http\Middleware\AuthenticateStorageDav;
use Illuminate\Support\Facades\Route;

// Deliberately outside the cookie/session/CSRF web group. Every request authenticates.
Route::match(['OPTIONS', 'PROPFIND', 'PROPPATCH', 'GET', 'HEAD', 'PUT', 'MKCOL', 'DELETE', 'MOVE', 'COPY', 'LOCK', 'UNLOCK'],
    'dav/{path?}', [StorageDavController::class, 'handle'])
    ->where('path', '.*')->middleware(AuthenticateStorageDav::class)->name('storage.dav');
