<?php

/*
|--------------------------------------------------------------------------
| Platform console (ORG-01, ROL-12, PRV-16)
|--------------------------------------------------------------------------
|
| Outside every organization's address. Open only to platform staff with
| confirmed two-factor authentication (ACC-02); everyone else gets "not
| found". Organization actions are for platform administrators only, and
| creating or changing an organization needs a recently confirmed password.
|
*/

use App\Http\Controllers\Platform\OrganizationController;
use App\Http\Controllers\Platform\SupportGrantController;
use App\Http\Middleware\EnsurePlatformStaff;
use App\Http\Middleware\EnsurePlatformTwoFactor;
use App\Http\Middleware\RequireRecentPassword;
use App\Models\Organization;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::prefix('platform')
    ->name('platform.')
    ->middleware(['auth', EnsurePlatformStaff::class, EnsurePlatformTwoFactor::class])
    ->group(function () {
        Route::redirect('/', '/platform/organizations')->name('home');

        Route::get('organizations', [OrganizationController::class, 'index'])->name('organizations.index');

        Route::get('organizations/create', [OrganizationController::class, 'create'])
            ->middleware([RequirePassword::class, 'can:create,'.Organization::class])
            ->name('organizations.create');
        Route::post('organizations', [OrganizationController::class, 'store'])
            ->middleware(['can:create,'.Organization::class, RequireRecentPassword::class, 'throttle:20,1'])
            ->name('organizations.store');

        Route::put('organizations/{organization:public_id}/status', [OrganizationController::class, 'updateStatus'])
            ->middleware(['can:changeStatus,organization', RequireRecentPassword::class, 'throttle:20,1'])
            ->name('organizations.status.update');

        Route::get('support', [SupportGrantController::class, 'index'])->name('support.index');
        Route::post('support', [SupportGrantController::class, 'store'])
            ->middleware([RequireRecentPassword::class, 'throttle:20,1'])
            ->name('support.store');
        Route::delete('support/{grant}', [SupportGrantController::class, 'destroy'])
            ->name('support.destroy');
    });
