<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\Access;

/**
 * Who sees and decides an organization's support grants (PRV-16).
 *
 * Owners decide. Owners and holders of "view audit history" see the list.
 * Both need a real membership: platform staff looking in under a grant do not
 * see the organization's grants, even though their view set includes the
 * audit history.
 */
class SupportGrantPolicy
{
    public function __construct(private readonly Access $access) {}

    public function viewAny(User $user, Organization $organization): bool
    {
        if ($user->activeMembershipIn($organization) === null) {
            return false;
        }

        return $this->access->isOwner($user, $organization)
            || $this->access->allows($user, Permission::ViewAudit, $organization);
    }

    /**
     * Approve, deny or end a grant.
     */
    public function decide(User $user, Organization $organization): bool
    {
        return $user->activeMembershipIn($organization) !== null
            && $this->access->isOwner($user, $organization);
    }
}
