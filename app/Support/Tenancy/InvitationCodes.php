<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Enums\OrganizationStatus;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * The approved cross-organization access to invitations (TEN-05). An
 * invitation is addressed to a person who is not yet a member, so it is found
 * by its secret code or by the invited email before any organization is
 * selected; everything done with it afterwards runs inside its organization.
 */
final class InvitationCodes
{
    public function find(mixed $code): ?Invitation
    {
        if (! is_string($code) || $code === '' || strlen($code) > 64) {
            return null;
        }

        return Tenancy::acrossOrganizations(
            fn (): ?Invitation => Invitation::query()->with('organization')->where('code', $code)->first(),
        );
    }

    public function findPending(mixed $code): ?Invitation
    {
        $invitation = $this->find($code);

        return $invitation !== null && $invitation->isPending() ? $invitation : null;
    }

    /**
     * Pending invitations addressed to this person's email, in any
     * organization. An account without an email has none.
     *
     * @return Collection<int, Invitation>
     */
    public function pendingFor(User $user): Collection
    {
        $email = strtolower((string) $user->email);

        if ($email === '') {
            return new Collection;
        }

        return Tenancy::acrossOrganizations(fn (): Collection => Invitation::query()
            ->with(['inviter', 'organization'])
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNull('accepted_at')
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
            ->whereHas('organization', fn ($query) => $query->where('status', OrganizationStatus::Active))
            ->latest()
            ->get());
    }

    /**
     * Deletes expired invitations in every organization (scheduled daily).
     */
    public function deleteExpired(): int
    {
        return Tenancy::acrossOrganizations(fn (): int => Invitation::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->delete());
    }
}
