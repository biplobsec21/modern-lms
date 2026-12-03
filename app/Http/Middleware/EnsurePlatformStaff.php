<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The console exists only for platform staff (ROL-12). Everyone else gets
 * "not found", as for an address that does not exist. The role is read from
 * the database on every request, so a revocation applies at once.
 */
class EnsurePlatformStaff
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->isPlatformStaff(), 404);

        return $next($request);
    }
}
