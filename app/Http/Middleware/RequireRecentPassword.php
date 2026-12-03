<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sensitive changes need a recently confirmed password (SEC-05).
 *
 * Laravel's RequirePassword sends the person back to the address that asked,
 * which for a form submission is a POST or PUT address with no page. This
 * one sends them back to the page the form was on instead, and the form is
 * submitted again from there.
 */
class RequireRecentPassword
{
    public const SESSION_KEY = 'auth.password_confirmed_at';

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $confirmedAt = (int) $request->session()->get(self::SESSION_KEY, 0);

        if (time() - $confirmedAt <= config()->integer('auth.password_timeout', 10800)) {
            return $next($request);
        }

        $request->session()->put('url.intended', url()->previous());

        return redirect()->route('password.confirm');
    }
}
