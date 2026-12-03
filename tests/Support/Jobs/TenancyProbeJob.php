<?php

declare(strict_types=1);

namespace Tests\Support\Jobs;

use App\Models\Branch;
use App\Support\Tenancy\CurrentOrganization;
use App\Support\Tenancy\Jobs\OrganizationScopedJob;
use App\Support\Tenancy\Jobs\RunsWithOrganization;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * Records which organization it ran in and how many branches it could see.
 */
final class TenancyProbeJob implements OrganizationScopedJob, ShouldQueue
{
    use Dispatchable, Queueable, RunsWithOrganization;

    /** @var list<array{organization: int, branches: int}> */
    public static array $runs = [];

    public function __construct()
    {
        $this->captureOrganization();
    }

    public function handle(CurrentOrganization $current): void
    {
        self::$runs[] = ['organization' => $current->id(), 'branches' => Branch::query()->count()];
    }
}
