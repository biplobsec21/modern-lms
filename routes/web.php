<?php

use App\Http\Controllers\Auth\InitialPasswordController;
use App\Http\Controllers\NoOrganizationController;
use App\Http\Controllers\Organizations\InvitationController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    // First sign-in: replace the temporary password an administrator set.
    // EnsurePasswordChanged (web group) keeps flagged users on these routes.
    Route::get('set-password', [InitialPasswordController::class, 'edit'])->name('password.set.edit');
    Route::put('set-password', [InitialPasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.set.update');

    // Signed in, but not an active member of any organization.
    Route::get('no-organization', NoOrganizationController::class)->name('no-organization');

    // An invitation is opened from outside the organization's address and is
    // looked up by its secret code.
    Route::post('invitations/{code}/accept', [InvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{code}', [InvitationController::class, 'decline'])->name('invitations.decline');
});

require __DIR__.'/password-reset.php';
require __DIR__.'/settings.php';
require __DIR__.'/platform.php';
// Last: /{organization}/... must not shadow any fixed path above.
require __DIR__.'/organization.php';
