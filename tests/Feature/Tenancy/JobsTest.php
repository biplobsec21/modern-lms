<?php

declare(strict_types=1);

/*
 * Queued jobs carry their organization and restore it on the worker (TEN-07).
 */

use App\Jobs\Otp\SendOtpSms;
use App\Models\Branch;
use App\Models\Organization;
use App\Support\Tenancy\CurrentOrganization;
use App\Support\Tenancy\Jobs\OrganizationScopedJob;
use App\Support\Tenancy\Jobs\RunsWithoutOrganization;
use App\Support\Tenancy\NoOrganizationSelected;
use Tests\Support\Jobs\TenancyProbeJob;

pest()->group('isolation');

beforeEach(function () {
    config(['queue.default' => 'sync']);
    TenancyProbeJob::$runs = [];
});

it('runs in the organization it was dispatched from, on a worker with no organization selected', function () {
    $organization = Organization::factory()->create();
    Branch::factory()->count(2)->create(['organization_id' => $organization->id]);
    Branch::factory()->create(['organization_id' => Organization::factory()->create()->id]);

    $job = withinOrganization($organization, fn () => new TenancyProbeJob);

    expect(app(CurrentOrganization::class)->has())->toBeFalse();

    dispatch($job);

    expect(TenancyProbeJob::$runs)->toBe([['organization' => $organization->id, 'branches' => 2]])
        ->and(app(CurrentOrganization::class)->has())->toBeFalse();
});

it('gives each of two jobs in sequence its own organization and nothing carries over', function () {
    [$a, $b] = Organization::factory()->count(2)->create();
    Branch::factory()->create(['organization_id' => $a->id]);

    $jobA = withinOrganization($a, fn () => new TenancyProbeJob);
    $jobB = withinOrganization($b, fn () => new TenancyProbeJob);

    dispatch($jobA);
    dispatch($jobB);

    expect(TenancyProbeJob::$runs)->toBe([
        ['organization' => $a->id, 'branches' => 1],
        ['organization' => $b->id, 'branches' => 0],
    ])->and(app(CurrentOrganization::class)->has())->toBeFalse();
});

it('cannot be created without an organization selected', function () {
    expect(fn () => new TenancyProbeJob)->toThrow(NoOrganizationSelected::class);
});

it('fails before touching data when the job carries no organization', function () {
    $job = withinOrganization(Organization::factory()->create(), fn () => new TenancyProbeJob);
    $job->organizationId = null;

    expect(fn () => dispatch($job))->toThrow(NoOrganizationSelected::class);

    expect(TenancyProbeJob::$runs)->toBe([]);
});

it('marks the passcode text message as a job without an organization', function () {
    expect(is_subclass_of(SendOtpSms::class, RunsWithoutOrganization::class))->toBeTrue()
        ->and(is_subclass_of(SendOtpSms::class, OrganizationScopedJob::class))->toBeFalse();
});
