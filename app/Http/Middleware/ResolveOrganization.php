<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\CurrentOrganization;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Selects the organization named by the first path segment (TEN-02).
 *
 * Runs before route-model binding, so every child model bound from the
 * address is already confined to this organization and a foreign identifier
 * is simply "not found" (TEN-05). Membership is read from the database on
 * every request, so a suspension takes effect at once (TEN-09).
 */
class ResolveOrganization
{
    public const SESSION_KEY = 'current_organization_id';

    public function __construct(private readonly CurrentOrganization $current) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $organization = $this->organization($request);

        abort_if(! $user instanceof User || $organization === null, 404);

        $membership = $user->activeMembershipIn($organization);

        // Non-members and suspended members cannot tell this organization
        // apart from one that does not exist.
        abort_if($membership === null, 404);

        if (! $organization->isActive()) {
            return Inertia::render('organizations/unavailable', [
                'organizationName' => $organization->name,
            ])->toResponse($request)->setStatusCode(403);
        }

        $this->current->set($organization);
        $request->route()?->setParameter('organization', $organization);
        $session = $request->session();
        $previous = $session->get(self::SESSION_KEY);

        // Opening a different organization issues a new session id, keeping
        // the data and the CSRF token so other open tabs keep working (SEC-05).
        // Sign-in already rotates it, so the first organization does not.
        if ($previous !== null && (int) $previous !== $organization->id) {
            $session->migrate(true);
        }

        $session->put(self::SESSION_KEY, $organization->id);
        $user->rememberOrganization($organization);

        URL::defaults(['organization' => $organization->slug]);

        // The response, Inertia props included, is fully built inside $next.
        // Clearing afterwards keeps the selection from outliving the request
        // in a long-running process (TEN-09).
        try {
            return $next($request);
        } finally {
            $this->current->clear();
        }
    }

    private function organization(Request $request): ?Organization
    {
        $value = $request->route('organization');

        if ($value instanceof Organization) {
            return $value;
        }

        return is_string($value)
            ? Organization::query()->where('slug', $value)->first()
            : null;
    }
}
