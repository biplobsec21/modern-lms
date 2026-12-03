<?php

declare(strict_types=1);

namespace App\Support\Invitations;

use App\Domain\Invitations\CannotInvite;
use App\Enums\MembershipStatus;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;

/**
 * Decides whether an account can be invited to an organization (ORG-06).
 * Both the request, for field errors, and the action, inside its lock, ask
 * the same question here.
 */
final class Invitees
{
    /**
     * @throws CannotInvite
     */
    public function assertInvitable(Organization $organization, ?User $invitee): User
    {
        if ($invitee === null) {
            throw CannotInvite::noAccount();
        }

        $membership = Membership::query()
            ->where('organization_id', $organization->id)
            ->where('user_id', $invitee->id)
            ->first();

        if ($membership !== null) {
            throw $membership->status === MembershipStatus::Suspended
                ? CannotInvite::membershipSuspended()
                : CannotInvite::alreadyMember();
        }

        if ($this->hasPending($organization, $invitee)) {
            throw CannotInvite::alreadyPending();
        }

        return $invitee;
    }

    public function hasPending(Organization $organization, User $invitee): bool
    {
        return Invitation::query()
            ->where('organization_id', $organization->id)
            ->where('invitee_id', $invitee->id)
            ->whereNull('accepted_at')
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->exists();
    }
}
