<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Horizon's own dashboard and API are turned off (openspec: background-jobs,
 * design decision 2): queue health is on the platform console's queues page.
 * Answers "not found" to everyone, so the dashboard's existence is not shown.
 */
final class DenyHorizonDashboard
{
    public function handle(Request $request, Closure $next): Response
    {
        abort(404);
    }
}
