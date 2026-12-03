<?php

use App\Http\Controllers\Settings\MobileChangeController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Change of mobile number: the number is replaced only after the passcode
    // sent to the new number has been entered.
    Route::post('settings/mobile', [MobileChangeController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('mobile.change.store');
    Route::get('settings/mobile/verify', [MobileChangeController::class, 'show'])->name('mobile.change.verify');
    Route::post('settings/mobile/verify', [MobileChangeController::class, 'update'])
        ->middleware('throttle:10,1')
        ->name('mobile.change.update');
    Route::post('settings/mobile/resend', [MobileChangeController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('mobile.change.resend');
    Route::delete('settings/mobile', [MobileChangeController::class, 'destroy'])->name('mobile.change.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
