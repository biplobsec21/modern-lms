<?php

use App\Http\Controllers\Auth\InitialPasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::prefix('{current_team}')
    ->middleware(['auth', EnsureTeamMembership::class])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
    });

Route::middleware(['auth'])->group(function () {
    // First sign-in: replace the temporary password an administrator set.
    // EnsurePasswordChanged (web group) keeps flagged users on these routes.
    Route::get('set-password', [InitialPasswordController::class, 'edit'])->name('password.set.edit');
    Route::put('set-password', [InitialPasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.set.update');

    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
});

require __DIR__.'/password-reset.php';
require __DIR__.'/settings.php';
require __DIR__.'/users.php';
