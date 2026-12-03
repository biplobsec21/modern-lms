<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Enums\MembershipStatus;
use App\Enums\OrganizationStatus;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The organizations a person may enter: those where both the membership and
 * the organization are active (ORG-05). This is one of the few approved
 * cross-organization readers (TEN-05).
 */
final class UserOrganizations
{
    /**
     * Active organizations of the user, ordered by name.
     *
     * @return Collection<int, Organization>
     */
    public function activeFor(User $user): Collection
    {
        $organizationIds = Tenancy::acrossOrganizations(
            fn (): array => Membership::query()
                ->where('user_id', $user->id)
                ->where('status', MembershipStatus::Active->value)
                ->pluck('organization_id')
                ->all(),
        );

        return Organization::query()
            ->whereIn('id', $organizationIds)
            ->where('status', OrganizationStatus::Active->value)
            ->orderByRaw('LOWER(name)')
            ->get()
            ->toBase();
    }

    /**
     * Where the user lands after signing in: the organization used last when
     * still available, otherwise the first available one by name.
     */
    public function landingFor(User $user): ?Organization
    {
        $organizations = $this->activeFor($user);

        return $organizations->firstWhere('id', $user->current_organization_id)
            ?? $organizations->first();
    }

    /**
     * The organization a session points at, when the user may still enter it.
     * The session value is a hint; membership is re-checked here (TEN-09).
     */
    public function fromSession(User $user, mixed $organizationId): ?Organization
    {
        if (! is_int($organizationId) && ! (is_string($organizationId) && ctype_digit($organizationId))) {
            return null;
        }

        return $this->activeFor($user)->firstWhere('id', (int) $organizationId);
    }
}
