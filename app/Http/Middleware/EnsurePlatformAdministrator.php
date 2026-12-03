<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages for platform administrators only (ROL-12). Platform support and
 * everyone else get "not found", as for an address that does not exist.
 * Runs after EnsurePlatformStaff and EnsurePlatformTwoFactor.
 */
class EnsurePlatformAdministrator
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->isPlatformAdministrator(), 404);

        return $next($request);
    }
}
