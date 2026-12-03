<?php

declare(strict_types=1);

namespace App\Support\Tenancy\Jobs;

use App\Support\Tenancy\CurrentOrganization;
use App\Support\Tenancy\NoOrganizationSelected;

/**
 * Implements OrganizationScopedJob: captures the organization selected when
 * the job is created and restores it, through middleware, when a worker runs
 * the job (TEN-07). Call captureOrganization() from the constructor.
 *
 * A job that uses its own middleware() must merge in
 * new RestoreOrganizationContext.
 */
trait RunsWithOrganization
{
    public ?int $organizationId = null;

    /**
     * @throws NoOrganizationSelected
     */
    protected function captureOrganization(): void
    {
        $this->organizationId = app(CurrentOrganization::class)->id();
    }

    public function organizationId(): ?int
    {
        return $this->organizationId;
    }

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [new RestoreOrganizationContext];
    }
}
