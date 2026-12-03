<?php

// User administration routes (openspec: mobile-login-demo-users, group 4).

use App\Http\Controllers\Users\UserController;
use App\Http\Controllers\Users\UserMobileController;
use App\Http\Controllers\Users\UserPasswordController;
use App\Http\Controllers\Users\UserRoleController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

// Accounts are identified by mobile number and email is optional, so these
// pages deliberately carry no email-verification middleware.
Route::prefix('{current_team}')
    ->middleware(['auth', EnsureTeamMembership::class])
    ->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->whereNumber('user')->name('users.edit');

        Route::patch('users/{user}/role', [UserRoleController::class, 'update'])->whereNumber('user')->name('users.role.update');
        Route::put('users/{user}/password', [UserPasswordController::class, 'update'])
            ->whereNumber('user')
            ->middleware('throttle:12,1')
            ->name('users.password.update');
        Route::patch('users/{user}/mobile', [UserMobileController::class, 'update'])->whereNumber('user')->name('users.mobile.update');
    });
