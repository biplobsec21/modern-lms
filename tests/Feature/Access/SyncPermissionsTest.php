<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\Organization;
use App\Models\Role;
use App\Support\Access\CurrentOrganizationTeamResolver;
use App\Support\Access\SyncPermissions;
use App\Support\Tenancy\CurrentOrganization;
use Spatie\Permission\Models\Permission as PermissionRecord;

/**
 * The catalogue and templates in the database, and the package's team
 * (ROL-01, ROL-02, ROL-08).
 */
test('the migration leaves every template as a global role with its permissions', function () {
    $roles = Role::query()->system()->with('permissions')->get()->keyBy('name');

    expect($roles)->toHaveCount(count(SystemRole::cases()))
        ->and(PermissionRecord::query()->pluck('name')->sort()->values()->all())
        ->toBe(collect(Permission::cases())->map->value->sort()->values()->all());

    foreach (SystemRole::cases() as $template) {
        expect($roles[$template->value]->permissions->pluck('name')->sort()->values()->all())
            ->toBe(collect($template->permissions())->map->value->sort()->values()->all());
    }
});

test('running the sync again changes nothing', function () {
    $before = Role::query()->system()->with('permissions')->get()->toArray();

    expect(app(SyncPermissions::class)->run())->toBe([])
        ->and(Role::query()->system()->with('permissions')->get()->toArray())->toBe($before);
});

test('the sync puts back a template permission removed in the database', function () {
    $owner = Role::query()->system()->where('name', SystemRole::Owner->value)->sole();
    $owner->permissions()->detach(PermissionRecord::query()->where('name', Permission::ManageRoles->value)->sole());

    app(SyncPermissions::class)->run();

    expect($owner->fresh()->permissions->pluck('name'))->toContain(Permission::ManageRoles->value);
});

test('a permission no longer in the catalogue is removed and reported', function () {
    PermissionRecord::query()->create(['name' => 'course:retired', 'guard_name' => 'web']);

    expect(app(SyncPermissions::class)->run())->toBe(['course:retired'])
        ->and(PermissionRecord::query()->where('name', 'course:retired')->exists())->toBeFalse();
});

test('the command reports the sync', function () {
    $this->artisan('lms:sync-permissions')
        ->expectsOutputToContain('in line with the code')
        ->assertSuccessful();
});

test('the package team is the current organization, and nothing outside one', function () {
    $organization = Organization::factory()->create();
    $resolver = new CurrentOrganizationTeamResolver;

    expect($resolver->getPermissionsTeamId())->toBeNull()
        ->and(app(CurrentOrganization::class)->runAs($organization, fn () => $resolver->getPermissionsTeamId()))->toBe($organization->id)
        ->and($resolver->getPermissionsTeamId())->toBeNull();
});

test('setting a team directly is refused, clearing it is allowed', function () {
    $resolver = new CurrentOrganizationTeamResolver;

    $resolver->setPermissionsTeamId(null);

    expect(fn () => $resolver->setPermissionsTeamId(5))->toThrow(LogicException::class, 'runAs');
});

test('a role gets a public id and is looked up only among templates and its own organization', function () {
    [$a, $b] = Organization::factory()->count(2)->create();
    $custom = Role::query()->create(['name' => 'Auditor', 'guard_name' => 'web', 'organization_id' => $a->id]);

    expect($custom->public_id)->toHaveLength(26)
        ->and(Role::query()->availableIn($a)->pluck('name'))->toContain('Auditor', 'owner')
        ->and(Role::query()->availableIn($b)->pluck('name'))->not->toContain('Auditor')->toContain('owner');
});
