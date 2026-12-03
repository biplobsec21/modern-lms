<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Models\Organization;
use Closure;
use Illuminate\Support\Facades\Context;

/**
 * The organization the current request or job works in (TEN-03).
 *
 * Bound as a scoped singleton, so it starts empty for every request and every
 * queued job. Reading it while empty throws: tenant code never falls back to
 * "all organizations" (TEN-04).
 */
final class CurrentOrganization
{
    private ?Organization $organization = null;

    /** Depth of Tenancy::acrossOrganizations() calls currently running. */
    private int $crossOrganizationDepth = 0;

    public function set(Organization $organization): void
    {
        $this->organization = $organization;

        Context::add('organization_id', $organization->id);
    }

    public function clear(): void
    {
        $this->organization = null;

        Context::forget('organization_id');
    }

    public function has(): bool
    {
        return $this->organization !== null;
    }

    /**
     * @throws NoOrganizationSelected
     */
    public function get(): Organization
    {
        return $this->organization ?? throw NoOrganizationSelected::forRead();
    }

    /**
     * @throws NoOrganizationSelected
     */
    public function id(): int
    {
        return $this->get()->id;
    }

    public function getOrNull(): ?Organization
    {
        return $this->organization;
    }

    /**
     * Run a callback inside the given organization, then restore whatever was
     * selected before. For console commands, seeders and provisioning, where
     * no request selected an organization.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function runAs(Organization $organization, Closure $callback): mixed
    {
        $previous = $this->organization;

        $this->set($organization);

        try {
            return $callback();
        } finally {
            $previous ? $this->set($previous) : $this->clear();
        }
    }

    /**
     * @internal Use Tenancy::acrossOrganizations().
     */
    public function enterCrossOrganization(): void
    {
        $this->crossOrganizationDepth++;
    }

    /**
     * @internal Use Tenancy::acrossOrganizations().
     */
    public function leaveCrossOrganization(): void
    {
        $this->crossOrganizationDepth = max(0, $this->crossOrganizationDepth - 1);
    }

    public function isCrossOrganization(): bool
    {
        return $this->crossOrganizationDepth > 0;
    }

    /**
     * Refuse to write a row of one organization while another is selected.
     *
     * @throws NoOrganizationSelected
     * @throws OrganizationMismatch
     */
    public function assertMayWrite(int $organizationId): void
    {
        if ($this->isCrossOrganization()) {
            return;
        }

        if ($this->id() !== $organizationId) {
            throw OrganizationMismatch::onWrite();
        }
    }
}
