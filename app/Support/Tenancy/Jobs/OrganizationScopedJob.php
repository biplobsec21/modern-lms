<?php

declare(strict_types=1);

namespace App\Support\Tenancy\Jobs;

/**
 * A queued job that works on one organization's data (TEN-07). Use the
 * RunsWithOrganization trait to implement it.
 */
interface OrganizationScopedJob
{
    public function organizationId(): ?int;
}
