<?php

use Illuminate\Support\Facades\Route;

// Legacy browser URL: use normal Encore Cloud sign-in and storage permissions.
// Desktop WebDAV is registered independently in routes/dav.php.
Route::get('/web-disk', function () {
    return redirect()->route('user-storage.index')->header('Cache-Control', 'no-store');
})->name('web-disk.index');
