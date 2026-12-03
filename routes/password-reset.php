<?php

// Password reset by one-time passcode (openspec: mobile-login-demo-users,
// specs/mobile-auth "Password reset by mobile"). It replaces Fortify's emailed
// reset link, which is disabled, and reuses its route names and paths.

use App\Http\Controllers\Auth\PasswordResetController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    Route::get('reset-password', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('reset-password/resend', [PasswordResetController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('password.resend');
    Route::post('reset-password', [PasswordResetController::class, 'update'])
        ->middleware('throttle:10,1')
        ->name('password.update');
});
