<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    /**
     * Routes a user who still has a temporary password may use:
     * the set-password page, its endpoint, and signing out.
     *
     * @var list<string>
     */
    private const ALLOWED_ROUTES = ['password.set.edit', 'password.set.update', 'logout'];

    /**
     * Send a user whose password was set by an administrator to the
     * set-password page until they have chosen their own.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->must_change_password || $request->routeIs(...self::ALLOWED_ROUTES)) {
            return $next($request);
        }

        // Scripted (non-Inertia) JSON calls cannot follow a page redirect.
        if ($request->expectsJson() && ! $request->hasHeader('X-Inertia')) {
            return response()->json([
                'message' => __('Set a new password before you continue.'),
                'redirect' => route('password.set.edit'),
            ], Response::HTTP_FORBIDDEN);
        }

        return redirect()->route('password.set.edit');
    }
}
