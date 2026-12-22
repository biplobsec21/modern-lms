<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Domain\Access\AccessDenied;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;

/**
 * Whether an account is one organization's alone, so its administrators may
 * recover it (ACC-03). A password or number set by an administrator lets them
 * sign in as the person, which would also reach everything else the account
 * can: a platform role, any other membership whatever its status, or a pending
 * invitation they could then accept. A named cross-organization read (TEN-05):
 * it answers yes or no and names no organization.
 *
 * Actions ask with the user row locked, which holds back a new membership or
 * invitation until they commit.
 */
final class AccountOwnership
{
    /**
     * @throws AccessDenied
     */
    public function assertSoleTo(User $user, Organization $organization): void
    {
        if (! $this->isSoleTo($user, $organization)) {
            throw AccessDenied::accountNotSolelyOfOrganization();
        }
    }

    public function isSoleTo(User $user, Organization $organization): bool
    {
        if ($user->isPlatformStaff()) {
            return false;
        }

        return Tenancy::acrossOrganizations(fn (): bool => ! Membership::query()
            ->where('user_id', $user->id)
            ->where('organization_id', '!=', $organization->id)
            ->exists()
            && ! Invitation::query()
                ->where('invitee_id', $user->id)
                ->where('organization_id', '!=', $organization->id)
                ->whereNull('accepted_at')
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
                ->exists());
    }
}
