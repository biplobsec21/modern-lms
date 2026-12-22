<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Feature;
use App\Models\Organization;
use App\Support\Features\Features;
use Closure;
use Illuminate\Http\Request;
use LogicException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Routes of an optional module answer "not found" while the module is off
 * for the organization in the address, whatever the person may do (ORG-11;
 * openspec: feature-flags, "A module that is off does not respond").
 *
 * Use as `->middleware('feature:ai-features')` on routes under
 * /{organization}/. It runs after ResolveOrganization. A route without an
 * organization, or a key that is not in the catalogue, is a programming
 * error and throws, so the first test of the route catches it.
 */
class EnsureFeatureEnabled
{
    public function __construct(private readonly Features $features) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $key): Response
    {
        $feature = Feature::from($key);
        $organization = $request->route('organization');

        if (! $organization instanceof Organization) {
            throw new LogicException("The feature:{$key} middleware needs a route under /{organization}/, after ResolveOrganization.");
        }

        abort_unless($this->features->enabled($feature, $organization), 404);

        return $next($request);
    }
}
