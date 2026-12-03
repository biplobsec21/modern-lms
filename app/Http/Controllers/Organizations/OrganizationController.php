<?php

namespace App\Http\Controllers\Organizations;

use App\Actions\Organizations\RenameOrganization;
use App\Data\RoleOption;
use App\Enums\MembershipStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organizations\SaveOrganizationRequest;
use App\Models\Invitation;
use App\Models\Membership;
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
        $canSuspend = Gate::allows('suspendMember', $organization);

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
                'status' => Membership::statusOf($member)->value,
                ...$this->memberActions($actor, $organization, $member, $canRemove, $canSuspend),
            ]),
            'invitations' => $organization->invitations()
                ->whereNull('accepted_at')
                ->with('role')
                ->latest()
                ->get()
                // Named by public id: the secret code reaches only the invitee (SEC-16).
                ->map(fn (Invitation $invitation) => [
                    'publicId' => $invitation->public_id,
                    'mobile' => $invitation->mobile,
                    'role' => $invitation->role === null ? null : RoleOption::from($invitation->role, withPermissions: false),
                    'createdAt' => $invitation->created_at?->toISOString(),
                    'expiresAt' => $invitation->expires_at?->toISOString(),
                    'expired' => $invitation->isExpired(),
                ]),
            'can' => [
                'update' => Gate::allows('update', $organization),
                'inviteMember' => Gate::allows('inviteMember', $organization),
                'cancelInvitation' => Gate::allows('cancelInvitation', $organization),
                'removeMember' => $canRemove,
                'suspendMember' => $canSuspend,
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

    /**
     * What the actor may do to this member, with the same rules the actions
     * enforce (ROL-06, ROL-13, ACC-07).
     *
     * @return array{canRemove: bool, canSuspend: bool, canReinstate: bool}
     */
    private function memberActions(User $actor, Organization $organization, User $member, bool $canRemove, bool $canSuspend): array
    {
        $manageable = ($canRemove || $canSuspend) && $this->guard->canManageMembership($actor, $organization, $member);
        $active = Membership::statusOf($member) === MembershipStatus::Active;

        return [
            'canRemove' => $canRemove && $manageable,
            'canSuspend' => $canSuspend && $manageable && $active,
            'canReinstate' => $canSuspend && $manageable && ! $active,
        ];
    }
}
