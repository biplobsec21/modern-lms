<?php

namespace App\Policies;

use App\Enums\OrganizationPermission;
use App\Models\Organization;
use App\Models\User;

/**
 * User administration inside one organization (organization).
 *
 * Every ability is checked against a specific organization: the actor must hold the
 * permission in that organization and, where a user is targeted, that user must be a
 * member of the same organization. Business conditions (role hierarchy, first sign-in)
 * are enforced by the domain rules in App\Domain\Users.
 */
class UserPolicy
{
    /**
     * Determine whether the actor can list the users of the organization.
     */
    public function viewAny(User $actor, Organization $organization): bool
    {
        return $actor->hasOrganizationPermission($organization, OrganizationPermission::ViewUsers);
    }

    /**
     * Determine whether the actor can open a user of the organization.
     */
    public function view(User $actor, User $target, Organization $organization): bool
    {
        return $this->allows($actor, $target, $organization, OrganizationPermission::ViewUsers);
    }

    /**
     * Determine whether the actor can create users in the organization.
     */
    public function create(User $actor, Organization $organization): bool
    {
        return $actor->hasOrganizationPermission($organization, OrganizationPermission::CreateUser);
    }

    /**
     * Determine whether the actor can change the user's role in the organization.
     */
    public function updateRole(User $actor, User $target, Organization $organization): bool
    {
        return $this->allows($actor, $target, $organization, OrganizationPermission::UpdateUserRole);
    }

    /**
     * Determine whether the actor can set a temporary password for the user.
     */
    public function resetPassword(User $actor, User $target, Organization $organization): bool
    {
        return $this->allows($actor, $target, $organization, OrganizationPermission::ResetUserPassword);
    }

    /**
     * Determine whether the actor can correct the user's mobile number.
     */
    public function updateMobile(User $actor, User $target, Organization $organization): bool
    {
        return $this->allows($actor, $target, $organization, OrganizationPermission::UpdateUserMobile);
    }

    private function allows(User $actor, User $target, Organization $organization, OrganizationPermission $permission): bool
    {
        return $actor->hasOrganizationPermission($organization, $permission) && $target->belongsToOrganization($organization);
    }
}
