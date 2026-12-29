<?php

use App\Http\Controllers\WebDiskBrowserController;
use Illuminate\Support\Facades\Route;

Route::prefix('web-disk')->name('web-disk.')->group(function () {
    Route::get('/', [WebDiskBrowserController::class, 'index'])->name('index');
    Route::post('/login', [WebDiskBrowserController::class, 'login'])->name('login');
    Route::post('/logout', [WebDiskBrowserController::class, 'logout'])->name('logout');
    Route::get('/listing', [WebDiskBrowserController::class, 'listing'])->name('listing');
    Route::post('/action', [WebDiskBrowserController::class, 'action'])->name('action');
    Route::put('/upload', [WebDiskBrowserController::class, 'upload'])->name('upload');
    Route::get('/download', [WebDiskBrowserController::class, 'download'])->name('download');
    Route::get('/preview', [WebDiskBrowserController::class, 'preview'])->name('preview');
});
