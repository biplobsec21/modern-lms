<?php

namespace App\Http\Middleware;

use App\Enums\AuditAction;
use App\Models\Organization;
use App\Models\SupportGrant;
use App\Models\User;
use App\Support\Access\SupportVisit;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Platform\SupportGrants;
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

    /** Request methods a support visit may use: reading only. */
    private const READ_METHODS = ['GET', 'HEAD'];

    public function __construct(
        private readonly CurrentOrganization $current,
        private readonly SupportGrants $grants,
        private readonly SupportVisit $supportVisit,
        private readonly AuditLog $audit,
    ) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $organization = $this->organization($request);

        abort_if(! $user instanceof User || $organization === null, 404);

        $membership = $user->activeMembershipIn($organization);

        if ($membership === null) {
            return $this->supportVisit($request, $next, $user, $organization);
        }

        if (! $organization->isActive()) {
            return $this->unavailable($request, $organization);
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

    /**
     * Admit platform staff through an active support grant, read-only.
     *
     * The person's organization choice is not touched: the session key and
     * the remembered organization stay as they were, so a support view is
     * never where they land after signing in.
     *
     * @param  Closure(Request): (Response)  $next
     */
    private function supportVisit(Request $request, Closure $next, User $user, Organization $organization): Response
    {
        $grant = $user->isPlatformStaff() ? $this->grants->activeFor($user, $organization) : null;

        // Non-members, suspended members and staff without an active grant of
        // their own cannot tell this organization apart from one that does
        // not exist.
        abort_if($grant === null, 404);

        if (! $organization->isActive()) {
            return $this->unavailable($request, $organization);
        }

        if (! $user->hasConfirmedTwoFactor()) {
            return EnsurePlatformTwoFactor::redirect();
        }

        $this->current->set($organization);
        $this->supportVisit->start($grant);
        $request->route()?->setParameter('organization', $organization);
        URL::defaults(['organization' => $organization->slug]);

        try {
            if (! in_array($request->method(), self::READ_METHODS, true)) {
                $this->record($request, $organization, $grant, AuditAction::SupportChangeRefused);

                abort(403, __('This is a read-only support view. Changes are not allowed.'));
            }

            // Recorded before the page runs, so a page that fails is still
            // logged as opened.
            $this->record($request, $organization, $grant, AuditAction::SupportPageViewed);

            return $next($request);
        } finally {
            $this->supportVisit->end();
            $this->current->clear();
        }
    }

    private function record(Request $request, Organization $organization, SupportGrant $grant, AuditAction $action): void
    {
        $this->audit->record($organization, $action, AuditSubject::for($grant), metadata: [
            'method' => $request->method(),
            'route' => $request->route()?->getName(),
            // The path only: a query string may hold search terms.
            'path' => '/'.ltrim($request->path(), '/'),
        ]);
    }

    private function unavailable(Request $request, Organization $organization): Response
    {
        return Inertia::render('organizations/unavailable', [
            'organizationName' => $organization->name,
        ])->toResponse($request)->setStatusCode(403);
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
