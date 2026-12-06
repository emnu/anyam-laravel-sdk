<?php

use Anyam\Sdk\Http\Controllers\SsoController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function (): void {
    Route::get('/auth/anyam/redirect', [SsoController::class, 'redirect'])->name('anyam.sso.redirect');
    Route::get('/auth/anyam/callback', [SsoController::class, 'callback'])->name('anyam.sso.callback');
    Route::post('/auth/anyam/logout', [SsoController::class, 'logout'])->name('anyam.sso.logout');
});
