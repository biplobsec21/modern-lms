<?php

declare(strict_types=1);

namespace App\Providers;

use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

/**
 * Horizon runs the workers (OPS-06); its dashboard is off. Routes answer 404
 * through `DenyHorizonDashboard`, and the authorization callback refuses
 * everyone as a second line, including in local development, where Horizon
 * would otherwise let anyone in.
 */
class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    protected function authorization(): void
    {
        Horizon::auth(fn (): bool => false);
    }

    protected function gate(): void
    {
        // No `viewHorizon` gate: nobody opens the dashboard.
    }
}
