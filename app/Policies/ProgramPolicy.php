<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Organization;
use App\Models\Program;
use App\Models\User;
use App\Support\Access\Access;

/**
 * Who may see and change an organization's programs (CRS-03). Anyone who
 * may view courses sees every program; "manage programs" covers creating,
 * editing and deleting any of them. A program of another organization is
 * never allowed.
 */
class ProgramPolicy
{
    public function __construct(private readonly Access $access) {}

    public function viewAny(User $user, Organization $organization): bool
    {
        return $this->access->allows($user, Permission::ViewCourses, $organization);
    }

    public function view(User $user, Program $program, Organization $organization): bool
    {
        return $program->organization_id === $organization->id
            && $this->access->allows($user, Permission::ViewCourses, $organization);
    }

    public function create(User $user, Organization $organization): bool
    {
        return $this->access->allows($user, Permission::ManagePrograms, $organization);
    }

    public function update(User $user, Program $program, Organization $organization): bool
    {
        return $this->manages($user, $program, $organization);
    }

    public function delete(User $user, Program $program, Organization $organization): bool
    {
        return $this->manages($user, $program, $organization);
    }

    private function manages(User $user, Program $program, Organization $organization): bool
    {
        return $program->organization_id === $organization->id
            && $this->access->allows($user, Permission::ManagePrograms, $organization);
    }
}
