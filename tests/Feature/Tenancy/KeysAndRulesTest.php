<?php

declare(strict_types=1);

/*
 * Organization-prefixed keys and paths (TEN-07, TEN-08) and validation rules
 * confined to the current organization (TEN-05).
 */

use App\Models\Branch;
use App\Models\Organization;
use App\Support\Tenancy\NoOrganizationSelected;
use App\Support\Tenancy\OrganizationKeys;
use App\Support\Tenancy\OrganizationRules;
use Illuminate\Support\Facades\Validator;

pest()->group('isolation');

// --- Keys and storage paths --------------------------------------------------

it('gives two organizations different cache, lock and rate-limit keys for the same name', function () {
    [$a, $b] = Organization::factory()->count(2)->create();

    $keys = fn () => [
        app(OrganizationKeys::class)->cache('dashboard-stats'),
        app(OrganizationKeys::class)->lock('enrolment'),
        app(OrganizationKeys::class)->rateLimit('invitations'),
    ];

    $forA = withinOrganization($a, $keys);
    $forB = withinOrganization($b, $keys);

    expect($forA)->toBe([
        "org:{$a->public_id}:cache:dashboard-stats",
        "org:{$a->public_id}:lock:enrolment",
        "org:{$a->public_id}:limit:invitations",
    ])->and(array_intersect($forA, $forB))->toBe([]);
});

it('generates a storage path inside the organization\'s own folder', function () {
    $organization = Organization::factory()->create();

    [$first, $second] = withinOrganization($organization, fn () => [
        app(OrganizationKeys::class)->storagePath('evidence', 'PDF'),
        app(OrganizationKeys::class)->storagePath('evidence', 'pdf'),
    ]);

    expect($first)->toMatch("#^organizations/{$organization->public_id}/evidence/[0-9a-z]{26}\\.pdf$#")
        ->and($second)->not->toBe($first);
});

it('keeps a hostile folder or extension inside the organization\'s folder', function () {
    $organization = Organization::factory()->create();

    $path = withinOrganization($organization, fn () => app(OrganizationKeys::class)->storagePath('../../other', 'p/h.p'));

    expect($path)->toStartWith("organizations/{$organization->public_id}/")
        ->and($path)->not->toContain('..')
        ->and(substr_count($path, '/'))->toBe(3)
        ->and($path)->toEndWith('.php');
});

it('refuses to build a key or path with no organization selected', function () {
    expect(fn () => app(OrganizationKeys::class)->cache('x'))->toThrow(NoOrganizationSelected::class)
        ->and(fn () => app(OrganizationKeys::class)->storagePath('evidence', 'pdf'))->toThrow(NoOrganizationSelected::class);
});

// --- Validation rules --------------------------------------------------------

it('treats a public id of another organization as not existing', function () {
    [$a, $b] = Organization::factory()->count(2)->create();
    $branchA = Branch::factory()->create(['organization_id' => $a->id]);

    $passes = fn (Organization $organization) => withinOrganization($organization, fn () => Validator::make(
        ['branch' => $branchA->public_id],
        ['branch' => [app(OrganizationRules::class)->exists('branches')]],
    )->passes());

    expect($passes($a))->toBeTrue()
        ->and($passes($b))->toBeFalse();
});

it('checks uniqueness within the current organization only', function () {
    [$a, $b] = Organization::factory()->count(2)->create();
    Branch::factory()->create(['organization_id' => $a->id, 'code' => 'DHK']);

    $passes = fn (Organization $organization) => withinOrganization($organization, fn () => Validator::make(
        ['code' => 'DHK'],
        ['code' => [app(OrganizationRules::class)->unique('branches', 'code')]],
    )->passes());

    expect($passes($a))->toBeFalse()
        ->and($passes($b))->toBeTrue();
});
