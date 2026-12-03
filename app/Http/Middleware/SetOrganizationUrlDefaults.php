<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Tenancy\UserOrganizations;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets pages outside /{organization}/ (account settings) link to the
 * organization pages of the session's organization, after checking the
 * membership again. Inside the prefix, ResolveOrganization sets the default.
 */
class SetOrganizationUrlDefaults
{
    public function __construct(private readonly UserOrganizations $organizations) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $request->hasSession()) {
            $organization = $this->organizations->fromSession($user, $request->session()->get(ResolveOrganization::SESSION_KEY))
                ?? $this->organizations->landingFor($user);

            if ($organization !== null) {
                URL::defaults(['organization' => $organization->slug]);
            }
        }

        return $next($request);
    }
}
