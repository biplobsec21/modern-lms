<?php

namespace App\Http\Controllers\Organizations;

use App\Actions\Organizations\RenameOrganization;
use App\Enums\OrganizationRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizations\SaveOrganizationRequest;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings of the organization in the address. Organizations are created and
 * archived by operators, not here (ORG-01).
 */
class OrganizationController extends Controller
{
    public function edit(Request $request, Organization $organization): Response
    {
        Gate::authorize('view', $organization);

        return Inertia::render('organizations/settings', [
            'organization' => [
                'publicId' => $organization->public_id,
                'name' => $organization->name,
                'slug' => $organization->slug,
            ],
            'members' => $organization->members()->orderBy('name')->get()->map(function (User $member) {
                /** @var Membership $membership */
                $membership = $member->getRelation('pivot');

                return [
                    'publicId' => $member->public_id,
                    'name' => $member->name,
                    'email' => $member->email,
                    'role' => $membership->role->value,
                    'role_label' => $membership->role->label(),
                ];
            }),
            'invitations' => $organization->invitations()
                ->whereNull('accepted_at')
                ->get()
                ->map(fn (Invitation $invitation) => [
                    'code' => $invitation->code,
                    'email' => $invitation->email,
                    'role' => $invitation->role->value,
                    'role_label' => $invitation->role->label(),
                    'created_at' => $invitation->created_at?->toISOString(),
                ]),
            'permissions' => $request->user()->toOrganizationPermissions($organization),
            'availableRoles' => OrganizationRole::assignable(),
        ]);
    }

    public function update(SaveOrganizationRequest $request, Organization $organization, RenameOrganization $renameOrganization): RedirectResponse
    {
        Gate::authorize('update', $organization);

        $renameOrganization->handle($request->user(), $organization, $request->validated('name'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Organization updated.')]);

        return to_route('organization.settings.edit');
    }
}
