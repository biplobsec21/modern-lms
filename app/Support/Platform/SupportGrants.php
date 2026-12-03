<?php

declare(strict_types=1);

namespace App\Support\Platform;

use App\Enums\SupportGrantEndReason;
use App\Enums\SupportGrantStatus;
use App\Models\Organization;
use App\Models\SupportGrant;
use App\Models\User;
use App\Support\Tenancy\CurrentOrganization;
use Closure;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads and locks support grants inside their organization (PRV-16).
 *
 * The console has no organization selected, and Actions do not select one
 * themselves, so grant work runs through here: each method selects the
 * grant's organization for exactly its own query.
 */
final class SupportGrants
{
    public function __construct(private readonly CurrentOrganization $current) {}

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function within(Organization $organization, Closure $callback): mixed
    {
        return $this->current->runAs($organization, $callback);
    }

    /**
     * The grant that lets this person into this organization right now.
     */
    public function activeFor(User $user, Organization $organization): ?SupportGrant
    {
        return $this->within($organization, fn (): ?SupportGrant => SupportGrant::query()
            ->active()
            ->where('requested_by', $user->id)
            ->latest('starts_at')
            ->first());
    }

    /**
     * The person's pending or active grant for this organization, if any.
     */
    public function openFor(User $user, Organization $organization): ?SupportGrant
    {
        return $this->within($organization, fn (): ?SupportGrant => SupportGrant::query()
            ->open()
            ->where('requested_by', $user->id)
            ->first());
    }

    /**
     * The grant row, locked for the rest of the transaction.
     */
    public function lock(SupportGrant $grant): SupportGrant
    {
        /** @var Organization $organization */
        $organization = Organization::query()->findOrFail($grant->organization_id);

        return $this->within($organization, fn (): SupportGrant => SupportGrant::query()
            ->lockForUpdate()
            ->findOrFail($grant->id));
    }

    /**
     * Pending and active grants of an organization, locked.
     *
     * @return Collection<int, SupportGrant>
     */
    public function lockOpen(Organization $organization): Collection
    {
        return $this->within($organization, fn (): Collection => SupportGrant::query()
            ->open()
            ->lockForUpdate()
            ->get());
    }

    /**
     * Save a grant inside its organization.
     */
    public function save(Organization $organization, SupportGrant $grant): void
    {
        $this->within($organization, fn () => $grant->save());
    }

    /**
     * Mark an approved grant ended, or a pending one cancelled.
     */
    public function close(Organization $organization, SupportGrant $grant, SupportGrantEndReason $reason, ?User $by): void
    {
        $pending = $grant->status === SupportGrantStatus::Pending;

        $grant->forceFill([
            'status' => $pending ? SupportGrantStatus::Cancelled : SupportGrantStatus::Ended,
            'ended_at' => now(),
            'ended_by' => $by?->id,
            'end_reason' => $reason,
        ]);

        $this->save($organization, $grant);
    }
}
