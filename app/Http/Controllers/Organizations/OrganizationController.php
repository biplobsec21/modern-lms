<?php

namespace App\Http\Controllers\Organizations;

use App\Actions\Organizations\RenameOrganization;
use App\Data\RoleOption;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizations\SaveOrganizationRequest;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\Guard;
use App\Support\Access\MemberRoles;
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
    public function __construct(
        private readonly MemberRoles $roles,
        private readonly Guard $guard,
    ) {}

    public function edit(Request $request, Organization $organization): Response
    {
        Gate::authorize('view', $organization);

        /** @var User $actor */
        $actor = $request->user();
        $members = $organization->members()->orderBy('name')->get();
        $roles = $this->roles->of($organization, array_values(array_map(fn (User $member) => $member->id, $members->all())));
        $canRemove = Gate::allows('removeMember', $organization);

        return Inertia::render('organizations/settings', [
            'organization' => [
                'publicId' => $organization->public_id,
                'name' => $organization->name,
                'slug' => $organization->slug,
            ],
            'members' => $members->map(fn (User $member) => [
                'publicId' => $member->public_id,
                'name' => $member->name,
                'email' => $member->email,
                'roles' => RoleOption::list($roles[$member->id] ?? [], withPermissions: false),
                'canRemove' => $canRemove && $this->guard->canManage($actor, $organization, $member),
            ]),
            'invitations' => $organization->invitations()
                ->whereNull('accepted_at')
                ->with('role')
                ->get()
                ->map(fn (Invitation $invitation) => [
                    'code' => $invitation->code,
                    'email' => $invitation->email,
                    'role' => $invitation->role === null ? null : RoleOption::from($invitation->role, withPermissions: false),
                    'created_at' => $invitation->created_at?->toISOString(),
                ]),
            'can' => [
                'update' => Gate::allows('update', $organization),
                'inviteMember' => Gate::allows('inviteMember', $organization),
                'cancelInvitation' => Gate::allows('cancelInvitation', $organization),
                'removeMember' => $canRemove,
            ],
            'availableRoles' => RoleOption::list($this->roles->grantableBy($actor, $organization), withPermissions: false),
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
