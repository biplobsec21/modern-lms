<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\AcademicPeriod;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\Access;

/**
 * Who manages an organization's academic and training periods (ORG-14).
 * One permission covers listing and changing them. A period of another
 * organization is never allowed, whatever the person holds there.
 */
class AcademicPeriodPolicy
{
    public function __construct(private readonly Access $access) {}

    public function viewAny(User $user, Organization $organization): bool
    {
        return $this->access->allows($user, Permission::ManageAcademicPeriods, $organization);
    }

    public function create(User $user, Organization $organization): bool
    {
        return $this->access->allows($user, Permission::ManageAcademicPeriods, $organization);
    }

    public function update(User $user, AcademicPeriod $period, Organization $organization): bool
    {
        return $this->manages($user, $period, $organization);
    }

    public function delete(User $user, AcademicPeriod $period, Organization $organization): bool
    {
        return $this->manages($user, $period, $organization);
    }

    private function manages(User $user, AcademicPeriod $period, Organization $organization): bool
    {
        return $period->organization_id === $organization->id
            && $this->access->allows($user, Permission::ManageAcademicPeriods, $organization);
    }
}
