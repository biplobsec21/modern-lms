<?php

declare(strict_types=1);

namespace App\Support\Platform;

use App\Models\SupportGrant;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Eloquent\Collection;

/**
 * A platform staff member's own support grants, across organizations
 * (PRV-16). A named cross-organization read: only grants the person
 * requested, never a colleague's.
 */
final class StaffSupportGrants
{
    public const LIMIT = 100;

    /**
     * Newest first, with each grant's organization.
     *
     * @return Collection<int, SupportGrant>
     */
    public function of(User $user): Collection
    {
        return Tenancy::acrossOrganizations(fn (): Collection => SupportGrant::query()
            ->with('organization:id,public_id,name,slug,status,timezone')
            ->where('requested_by', $user->id)
            ->latest('requested_at')
            ->latest('id')
            ->limit(self::LIMIT)
            ->get());
    }

    /**
     * One of the person's own grants by public identifier; null for anyone
     * else's, so it answers "not found".
     */
    public function find(User $user, string $publicId): ?SupportGrant
    {
        return Tenancy::acrossOrganizations(fn (): ?SupportGrant => SupportGrant::query()
            ->where('requested_by', $user->id)
            ->where('public_id', $publicId)
            ->first());
    }
}
