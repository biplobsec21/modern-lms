<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Support\Access\Access;

/**
 * Roles of one organization (ROL-01, ROL-03).
 *
 * Templates are shared and read-only; custom roles belong to one
 * organization. Controllers look roles up through MemberRoles::find(), so a
 * role of another organization never reaches these checks.
 */
class RolePolicy
{
    public function __construct(private readonly Access $access) {}

    public function viewAny(User $user, Organization $organization): bool
    {
        return $this->access->allows($user, Permission::ManageRoles, $organization)
            || $this->access->allows($user, Permission::ViewPermissionMatrix, $organization);
    }

    public function viewMatrix(User $user, Organization $organization): bool
    {
        return $this->access->allows($user, Permission::ViewPermissionMatrix, $organization);
    }

    public function create(User $user, Organization $organization): bool
    {
        return $this->access->allows($user, Permission::ManageRoles, $organization);
    }

    public function update(User $user, Role $role, Organization $organization): bool
    {
        return $this->ownCustomRole($role, $organization)
            && $this->access->allows($user, Permission::ManageRoles, $organization);
    }

    public function delete(User $user, Role $role, Organization $organization): bool
    {
        return $this->update($user, $role, $organization);
    }

    private function ownCustomRole(Role $role, Organization $organization): bool
    {
        return $role->organization_id === $organization->id;
    }
}
