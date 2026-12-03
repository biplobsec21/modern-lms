<?php

declare(strict_types=1);

use App\Enums\OrganizationStatus;
use App\Enums\SystemRole;
use App\Models\Organization;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * The console's organization list (ORG-01): counts and status only, no data
 * from inside an organization (ROL-12).
 */

function listedOrganizations(User $viewer, array $query = []): array
{
    $props = [];

    test()->actingAs($viewer)
        ->get(route('platform.organizations.index', $query))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$props) {
            $props = $page->toArray()['props'];
        });

    return $props;
}

it('lists organizations with owner and member counts', function () {
    $organization = Organization::factory()->create(['name' => 'Counted Institute']);
    $owner = User::factory()->create(['name' => 'Secret Owner Name']);
    $organization->addMember($owner, SystemRole::Owner);
    $organization->addMember(User::factory()->create(), SystemRole::Learner);

    $props = listedOrganizations(User::factory()->platformAdministrator()->create());
    $row = collect($props['organizations']['data'])->firstWhere('name', 'Counted Institute');

    expect($row)->toMatchArray([
        'publicId' => $organization->public_id,
        'slug' => $organization->slug,
        'status' => 'active',
        'activeOwners' => 1,
        'activeMembers' => 2,
    ])
        ->and(array_keys($row))->not->toContain('id')
        ->and(json_encode($props['organizations']))->not->toContain('Secret Owner Name')
        ->and(json_encode($props['organizations']))->not->toContain($owner->mobile)
        ->and($props['can'])->toBe(['create' => true, 'changeStatus' => true]);
});

it('filters by status and searches by name or slug', function () {
    Organization::factory()->create(['name' => 'Alpha Academy']);
    Organization::factory()->create(['name' => 'Beta Academy', 'status' => OrganizationStatus::Suspended]);
    Organization::factory()->create(['name' => 'Gamma College', 'slug' => 'gamma-college', 'status' => OrganizationStatus::Suspended]);
    $admin = User::factory()->platformAdministrator()->create();

    $suspended = listedOrganizations($admin, ['status' => 'suspended']);
    expect(collect($suspended['organizations']['data'])->pluck('name')->sort()->values()->all())->toBe(['Beta Academy', 'Gamma College']);

    $search = listedOrganizations($admin, ['search' => 'academy', 'status' => 'suspended']);
    expect(collect($search['organizations']['data'])->pluck('name')->all())->toBe(['Beta Academy']);

    $slug = listedOrganizations($admin, ['search' => 'gamma-coll']);
    expect(collect($slug['organizations']['data'])->pluck('name')->all())->toBe(['Gamma College']);
});

it('shows platform support the list without create or status controls', function () {
    Organization::factory()->create();

    $props = listedOrganizations(User::factory()->platformStaff()->create());

    expect($props['can'])->toBe(['create' => false, 'changeStatus' => false])
        ->and($props['organizations']['data'])->toHaveCount(1);
});
