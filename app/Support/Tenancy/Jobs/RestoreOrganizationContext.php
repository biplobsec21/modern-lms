<?php

declare(strict_types=1);

namespace App\Support\Tenancy\Jobs;

use App\Models\Organization;
use App\Support\Tenancy\CurrentOrganization;
use App\Support\Tenancy\NoOrganizationSelected;
use Closure;

/**
 * Job middleware: selects the job's organization for the duration of the
 * job and clears it afterwards, so the next job on the same worker starts
 * with no organization (TEN-07). A job without an organization fails before
 * it touches any data.
 */
final class RestoreOrganizationContext
{
    /**
     * @param  Closure(object): mixed  $next
     */
    public function handle(object $job, Closure $next): mixed
    {
        $organizationId = $job instanceof OrganizationScopedJob ? $job->organizationId() : null;

        if ($organizationId === null) {
            throw NoOrganizationSelected::forJob($job::class);
        }

        $organization = Organization::query()->findOrFail($organizationId);
        $current = app(CurrentOrganization::class);

        $current->set($organization);

        try {
            return $next($job);
        } finally {
            $current->clear();
        }
    }
}
