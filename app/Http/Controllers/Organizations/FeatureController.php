<?php

declare(strict_types=1);

namespace App\Http\Controllers\Organizations;

use App\Actions\Features\SetOrganizationFeature;
use App\Data\OrganizationFeatureRow;
use App\Enums\Feature;
use App\Http\Controllers\Controller;
use App\Http\Requests\Features\UpdateOrganizationFeatureRequest;
use App\Models\Organization;
use App\Models\User;
use App\Support\Features\Features;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings → Features (ORG-11; openspec: feature-flags, "Organization
 * features page", "Organization choice"): the optional modules this
 * organization may switch. {feature} is a catalogue key, not a record of the
 * organization; a key that is unknown, not built or kept for the platform is
 * "not found".
 */
class FeatureController extends Controller
{
    public function index(Organization $organization, Features $features): Response
    {
        Gate::authorize('manageFeatures', $organization);

        return Inertia::render('organizations/features', [
            // Not "features": that name is the shared prop of enabled keys.
            'flags' => OrganizationFeatureRow::for($organization, $features),
        ]);
    }

    public function update(
        UpdateOrganizationFeatureRequest $request,
        Organization $organization,
        Feature $feature,
        Features $features,
        SetOrganizationFeature $setFeature,
    ): RedirectResponse {
        Gate::authorize('manageFeatures', $organization);

        abort_unless($features->isOfferedToOrganizations($feature), 404);

        /** @var User $user */
        $user = $request->user();

        // A flag the platform has locked comes back as a domain conflict
        // with its message; see DomainExceptionResponse.
        $setFeature->handle($user, $organization, $feature, $request->boolean('enabled'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __(
            $request->boolean('enabled') ? ':feature is now on.' : ':feature is now off.',
            ['feature' => __($feature->label())],
        )]);

        return to_route('organization.features.index', ['organization' => $organization->slug]);
    }
}
