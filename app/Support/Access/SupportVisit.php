<?php

declare(strict_types=1);

namespace App\Support\Access;

use App\Models\Organization;
use App\Models\SupportGrant;

/**
 * The support grant the current request runs under, if any (PRV-16).
 *
 * Set by ResolveOrganization when platform staff open an organization's page
 * through an active grant. Scoped to the request or job, so it never outlives
 * it. Access reads it for the read-only permission set, and AuditLog stamps
 * every entry with the grant (AUD-08).
 */
final class SupportVisit
{
    private ?SupportGrant $grant = null;

    public function start(SupportGrant $grant): void
    {
        $this->grant = $grant;
    }

    public function end(): void
    {
        $this->grant = null;
    }

    public function grant(): ?SupportGrant
    {
        return $this->grant;
    }

    /**
     * The grant when it belongs to this organization; null otherwise.
     */
    public function grantFor(Organization|int $organization): ?SupportGrant
    {
        $id = $organization instanceof Organization ? $organization->id : $organization;

        return $this->grant !== null && $this->grant->organization_id === $id ? $this->grant : null;
    }

    public function isActive(): bool
    {
        return $this->grant !== null;
    }
}
