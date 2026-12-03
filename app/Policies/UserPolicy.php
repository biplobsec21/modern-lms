<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\Access;

/**
 * User administration inside one organization.
 *
 * Every ability is checked against a specific organization: the actor must
 * hold the permission there (Access checks the active membership first) and,
 * where a user is targeted, that user must be a member of the same
 * organization and must not be the actor: nobody uses staff permissions on
 * their own record (ROL-08, ROL-13). Conditions that depend on what the
 * target holds are enforced by App\Domain\Access\GrantRules in the Actions.
 */
class UserPolicy
{
    public function __construct(private readonly Access $access) {}

    public function viewAny(User $actor, Organization $organization): bool
    {
        return $this->access->allows($actor, Permission::ViewUsers, $organization);
    }

    /**
     * Open another user's page in user administration.
     */
    /**
     * Suspended members can be looked at, though not changed (ACC-07).
     */
    public function view(User $actor, User $target, Organization $organization): bool
    {
        return ! $actor->is($target)
            && $this->access->allows($actor, Permission::ViewUsers, $organization)
            && Membership::query()
                ->where('organization_id', $organization->id)
                ->where('user_id', $target->id)
                ->exists();
    }

    public function create(User $actor, Organization $organization): bool
    {
        return $this->access->allows($actor, Permission::CreateUser, $organization);
    }

    /**
     * Grant and revoke the user's roles in the organization.
     */
    public function manageRoles(User $actor, User $target, Organization $organization): bool
    {
        return $this->allows($actor, $target, $organization, Permission::ManageRoleAssignments);
    }

    public function resetPassword(User $actor, User $target, Organization $organization): bool
    {
        return $this->allows($actor, $target, $organization, Permission::ResetUserPassword);
    }

    public function updateMobile(User $actor, User $target, Organization $organization): bool
    {
        return $this->allows($actor, $target, $organization, Permission::UpdateUserMobile);
    }

    private function allows(User $actor, User $target, Organization $organization, Permission $permission): bool
    {
        return ! $actor->is($target)
            && $this->access->allows($actor, $permission, $organization)
            && $target->belongsToOrganization($organization);
    }
}
