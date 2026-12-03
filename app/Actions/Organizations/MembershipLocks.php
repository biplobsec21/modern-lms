<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Domain\Users\NotAMemberOfOrganization;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;

/**
 * Locks the actor's and the target's membership rows for the rest of the
 * transaction and returns the target's.
 */
final class MembershipLocks
{
    /**
     * @throws NotAMemberOfOrganization
     */
    public static function lock(Organization $organization, User $actor, User $target): Membership
    {
        $memberships = Membership::query()
            ->where('organization_id', $organization->id)
            ->whereIn('user_id', [$actor->id, $target->id])
            ->lockForUpdate()
            ->get()
            ->keyBy('user_id');

        if (! $memberships->get($actor->id)?->isActive()) {
            throw NotAMemberOfOrganization::actor();
        }

        return $memberships->get($target->id) ?? throw NotAMemberOfOrganization::user();
    }
}
