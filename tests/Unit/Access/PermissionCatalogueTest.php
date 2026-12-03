<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Enums\PermissionGroup;
use App\Enums\SystemRole;

/**
 * The permission catalogue and system role templates (ROL-01, ROL-02, ROL-07).
 */
function accessTranslations(string $locale): array
{
    return json_decode((string) file_get_contents(__DIR__."/../../../lang/{$locale}.json"), true, flags: JSON_THROW_ON_ERROR);
}

test('permission keys are unique and hold no wildcard or platform permission', function () {
    $keys = array_map(fn (Permission $permission) => $permission->value, Permission::cases());

    expect($keys)->toHaveCount(count(array_unique($keys)));

    foreach ($keys as $key) {
        expect($key)->not->toContain('*')->not->toContain('platform');
    }
});

test('every permission belongs to a group that lists it', function () {
    foreach (Permission::cases() as $permission) {
        expect($permission->group()->permissions())->toContain($permission);
    }

    expect(array_merge(...array_map(fn (PermissionGroup $group) => $group->permissions(), PermissionGroup::cases())))
        ->toHaveCount(count(Permission::cases()));
});

test('the owner holds every permission, the administrator all but managing roles, the learner none', function () {
    expect(SystemRole::Owner->permissions())->toBe(Permission::cases())
        ->and(SystemRole::Administrator->permissions())->toBe(array_values(array_filter(Permission::cases(), fn (Permission $p) => $p !== Permission::ManageRoles)))
        ->and(SystemRole::Learner->permissions())->toBe([]);
});

test('managing roles is a separate permission held only by owners', function () {
    expect(Permission::ManageRoles->isSeparate())->toBeTrue()
        ->and(Permission::ManageRoles->heldBy())->toBe([SystemRole::Owner]);
});

test('the fourteen templates of the specification exist', function () {
    expect(SystemRole::cases())->toHaveCount(14);
});

test('system role names are recognised whatever their case', function () {
    expect(SystemRole::isSystemName('administrator'))->toBeTrue()
        ->and(SystemRole::isSystemName('Training Manager'))->toBeTrue()
        ->and(SystemRole::isSystemName('Auditor'))->toBeFalse();
});

test('every permission, group and template label is translated', function () {
    $en = accessTranslations('en');
    $bn = accessTranslations('bn');

    $labels = [
        ...array_map(fn (Permission $permission) => $permission->label(), Permission::cases()),
        ...array_map(fn (PermissionGroup $group) => $group->label(), PermissionGroup::cases()),
        ...array_map(fn (SystemRole $role) => $role->label(), SystemRole::cases()),
    ];

    foreach ($labels as $label) {
        expect($en)->toHaveKey($label)
            ->and($bn)->toHaveKey($label);
    }
});
