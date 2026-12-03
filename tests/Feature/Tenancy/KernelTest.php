<?php

declare(strict_types=1);

/*
 * The tenancy kernel: current organization, fail-closed scope, write guards
 * and the one approved cross-organization path (TEN-03, TEN-04, TEN-05).
 * openspec: tenancy-kernel, specs/tenant-isolation.
 */

use App\Models\Branch;
use App\Models\Organization;
use App\Support\Tenancy\CurrentOrganization;
use App\Support\Tenancy\NoOrganizationSelected;
use App\Support\Tenancy\OrganizationMismatch;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\Context;

pest()->group('isolation');

/**
 * @return array{0: Organization, 1: Organization, 2: Branch, 3: Branch}
 */
function organizationsWithBranches(): array
{
    [$a, $b] = Organization::factory()->count(2)->create();

    $branchA = Branch::factory()->create(['organization_id' => $a->id, 'code' => 'AAA']);
    $branchB = Branch::factory()->create(['organization_id' => $b->id, 'code' => 'BBB']);

    return [$a, $b, $branchA, $branchB];
}

// --- Fail-closed reads -------------------------------------------------------

it('refuses to read organization-owned data when no organization is selected', function () {
    organizationsWithBranches();

    expect(fn () => Branch::query()->count())->toThrow(NoOrganizationSelected::class)
        ->and(fn () => Branch::query()->first())->toThrow(NoOrganizationSelected::class)
        ->and(fn () => app(CurrentOrganization::class)->get())->toThrow(NoOrganizationSelected::class);
});

it('returns only the current organization\'s rows, and another organization\'s row is not found', function () {
    [$a, , $branchA, $branchB] = organizationsWithBranches();

    withinOrganization($a, function () use ($branchA, $branchB) {
        expect(Branch::query()->pluck('id')->all())->toBe([$branchA->id])
            ->and(Branch::query()->find($branchB->id))->toBeNull()
            ->and(Branch::query()->where('public_id', $branchB->public_id)->exists())->toBeFalse();
    });
});

// --- Writes ------------------------------------------------------------------

it('fills the organization on create from the current organization', function () {
    $organization = Organization::factory()->create();

    $branch = withinOrganization($organization, fn () => Branch::query()->create(['name' => 'Main', 'code' => 'MAIN']));

    expect($branch->organization_id)->toBe($organization->id);
});

it('refuses to create a row with no organization selected', function () {
    expect(fn () => Branch::query()->create(['name' => 'Main', 'code' => 'MAIN']))
        ->toThrow(NoOrganizationSelected::class);

    expect(Tenancy::acrossOrganizations(fn () => Branch::query()->count()))->toBe(0);
});

it('refuses to create a row for another organization than the selected one', function () {
    [$a, $b] = Organization::factory()->count(2)->create();

    expect(fn () => withinOrganization($a, fn () => Branch::query()->create([
        'organization_id' => $b->id, 'name' => 'Sneaky', 'code' => 'SNK',
    ])))->toThrow(OrganizationMismatch::class);

    expect(withinOrganization($b, fn () => Branch::query()->count()))->toBe(0);
});

it('refuses to update or delete another organization\'s row loaded elsewhere', function () {
    [$a, $b, , $branchB] = organizationsWithBranches();

    $loaded = withinOrganization($b, fn () => Branch::query()->findOrFail($branchB->id));

    expect(fn () => withinOrganization($a, fn () => $loaded->update(['name' => 'Changed'])))
        ->toThrow(OrganizationMismatch::class)
        ->and(fn () => withinOrganization($a, fn () => $loaded->delete()))
        ->toThrow(OrganizationMismatch::class);

    expect(withinOrganization($b, fn () => Branch::query()->findOrFail($branchB->id)->name))->toBe($branchB->name);
});

it('refuses to move a row to another organization', function () {
    [$a, $b, $branchA] = organizationsWithBranches();

    expect(fn () => withinOrganization($a, fn () => Branch::query()->findOrFail($branchA->id)->update(['organization_id' => $b->id])))
        ->toThrow(OrganizationMismatch::class);

    expect(withinOrganization($a, fn () => Branch::query()->count()))->toBe(1);
});

// --- Context -----------------------------------------------------------------

it('restores the previous organization after runAs, even when the callback throws', function () {
    [$a, $b] = Organization::factory()->count(2)->create();
    $current = app(CurrentOrganization::class);

    withinOrganization($a, function () use ($a, $b, $current) {
        try {
            withinOrganization($b, function () use ($b, $current) {
                expect($current->id())->toBe($b->id);

                throw new RuntimeException('failed');
            });
        } catch (RuntimeException) {
            // expected
        }

        expect($current->id())->toBe($a->id);
    });

    expect($current->has())->toBeFalse();
});

it('adds the organization to the log context while it is selected', function () {
    $organization = Organization::factory()->create();

    withinOrganization($organization, fn () => expect(Context::get('organization_id'))->toBe($organization->id));

    expect(Context::has('organization_id'))->toBeFalse();
});

// --- Approved cross-organization path ---------------------------------------

it('lifts the scope only inside acrossOrganizations, including when nested', function () {
    [, , $branchA, $branchB] = organizationsWithBranches();

    $ids = Tenancy::acrossOrganizations(function () {
        $inner = Tenancy::acrossOrganizations(fn () => Branch::query()->count());

        return [$inner, Branch::query()->orderBy('id')->pluck('id')->all()];
    });

    expect($ids)->toBe([2, [$branchA->id, $branchB->id]])
        ->and(app(CurrentOrganization::class)->isCrossOrganization())->toBeFalse()
        ->and(fn () => Branch::query()->count())->toThrow(NoOrganizationSelected::class);
});

it('closes the cross-organization path again when its callback throws', function () {
    try {
        Tenancy::acrossOrganizations(fn () => throw new RuntimeException('failed'));
    } catch (RuntimeException) {
        // expected
    }

    expect(app(CurrentOrganization::class)->isCrossOrganization())->toBeFalse();
});
