<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Platform staff use the console and support views only with confirmed
 * two-factor authentication (ACC-02, SEC-03). Until then they are sent to
 * set it up, and see no console data.
 */
class EnsurePlatformTwoFactor
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! $user->hasConfirmedTwoFactor()) {
            return self::redirect();
        }

        return $next($request);
    }

    public static function redirect(): Response
    {
        Inertia::flash('toast', [
            'type' => 'warning',
            'message' => __('Platform staff must turn on two-factor authentication before using the console.'),
        ]);

        return redirect()->route('security.edit');
    }
}
