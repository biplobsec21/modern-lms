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
| The queues and features pages are for platform administrators only.
|
*/

use App\Http\Controllers\Platform\FeatureController;
use App\Http\Controllers\Platform\OrganizationController;
use App\Http\Controllers\Platform\QueueController;
use App\Http\Controllers\Platform\SupportGrantController;
use App\Http\Middleware\EnsurePlatformAdministrator;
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

        // Queue health and failed jobs (OPS-06, OPS-07): administrators only;
        // platform support gets "not found".
        Route::middleware(EnsurePlatformAdministrator::class)->group(function () {
            Route::get('queues', [QueueController::class, 'index'])->name('queues.index');
            Route::post('queues/failed/{uuid}/retry', [QueueController::class, 'retry'])
                ->whereUuid('uuid')
                ->middleware('throttle:30,1')
                ->name('queues.failed.retry');
            Route::delete('queues/failed/{uuid}', [QueueController::class, 'destroy'])
                ->whereUuid('uuid')
                ->middleware('throttle:30,1')
                ->name('queues.failed.destroy');

            // Defaults and locks of the optional modules (ORG-11). Changing
            // one reaches every organization, so it needs the password again.
            Route::get('features', [FeatureController::class, 'index'])->name('features.index');
            Route::put('features/{feature}', [FeatureController::class, 'update'])
                ->middleware([RequireRecentPassword::class, 'throttle:20,1'])
                ->name('features.update');
        });
    });
