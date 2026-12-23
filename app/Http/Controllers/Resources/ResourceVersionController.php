<?php

namespace App\Http\Controllers\Resources;

use App\Actions\Resources\SupersedeResource;
use App\Data\ResourceDetails;
use App\Data\ResourceFormOptions;
use App\Domain\Resources\ResourceArchived;
use App\Http\Controllers\Controller;
use App\Http\Requests\Resources\SupersedeResourceRequest;
use App\Models\LibraryResource;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Superseding a library resource (RES-05): the form for a new version and
 * the request that adds it.
 */
class ResourceVersionController extends Controller
{
    public function create(Organization $organization, LibraryResource $resource): Response|RedirectResponse
    {
        Gate::authorize('supersede', [$resource, $organization]);

        if ($resource->isArchived()) {
            return ResourceController::refuseArchived($organization, $resource);
        }

        return Inertia::render('resources/versions/create', [
            'resource' => ResourceDetails::from($resource, $organization),
            'options' => ResourceFormOptions::all(),
        ]);
    }

    public function store(SupersedeResourceRequest $request, Organization $organization, LibraryResource $resource, SupersedeResource $supersedeResource): RedirectResponse
    {
        Gate::authorize('supersede', [$resource, $organization]);

        $actor = $request->user();
        abort_if(! $actor instanceof User, 403);

        try {
            $resource = ResourceController::withFieldErrors(fn (): LibraryResource => $supersedeResource->handle(
                $actor, $organization, $resource, $request->toData(), $request->upload(),
            ));
        } catch (ResourceArchived) {
            return ResourceController::refuseArchived($organization, $resource);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Version :number added.', ['number' => (int) $resource->currentVersion?->number])]);

        return to_route('organization.resources.show', ['organization' => $organization->slug, 'resource' => $resource->public_id]);
    }
}
