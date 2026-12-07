<?php

use Anyam\Sdk\Http\Controllers\InternalPlatformController;
use Illuminate\Support\Facades\Route;

Route::prefix('_anyam')->group(function (): void {
    Route::get('/health', [InternalPlatformController::class, 'health'])->name('anyam.internal.health');

    Route::middleware('anyam.signed')->group(function (): void {
        Route::get('/diagnostics', [InternalPlatformController::class, 'diagnostics'])->name('anyam.internal.diagnostics');
        Route::get('/logs', [InternalPlatformController::class, 'logs'])->name('anyam.internal.logs');
        Route::post('/timers/{key}/run', [InternalPlatformController::class, 'runTimer'])
            ->where('key', '.*')
            ->name('anyam.internal.timers.run');
    });
});
