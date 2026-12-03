<?php

declare(strict_types=1);

use App\Domain\Access\AccessDenied;
use App\Domain\Access\GrantRules;
use App\Enums\Permission;
use App\Enums\SystemRole;

/**
 * Who may hand out which permissions (ROL-03, ROL-06, ROL-13).
 */
beforeEach(function () {
    $this->rules = new GrantRules;
    $this->admin = SystemRole::Administrator->permissions();
});

test('a role whose permissions you all hold can be granted', function () {
    $this->rules->assertCanGrant($this->admin, SystemRole::Teacher->permissions(), roleIsOwner: false, actorIsOwner: false);
    $this->rules->assertCanGrant($this->admin, [Permission::ViewAudit, Permission::ExportAudit], roleIsOwner: false, actorIsOwner: false);
})->throwsNoExceptions();

test('a role with a permission you lack cannot be granted', function () {
    $this->rules->assertCanGrant($this->admin, [Permission::ViewAudit, Permission::ManageRoles], roleIsOwner: false, actorIsOwner: false);
})->throws(AccessDenied::class, 'because you do not hold it');

test('holding every other permission does not imply managing roles', function () {
    $everythingElse = array_values(array_filter(Permission::cases(), fn (Permission $p) => $p !== Permission::ManageRoles));

    expect(fn () => $this->rules->assertCanGrant($everythingElse, [Permission::ManageRoles], false, false))
        ->toThrow(AccessDenied::class);
});

test('only an owner grants or revokes the owner role', function () {
    expect(fn () => $this->rules->assertCanGrant(SystemRole::Owner->permissions(), SystemRole::Owner->permissions(), roleIsOwner: true, actorIsOwner: false))
        ->toThrow(AccessDenied::class, 'Only an owner')
        ->and(fn () => $this->rules->assertCanRevoke(roleIsOwner: true, actorIsOwner: false))
        ->toThrow(AccessDenied::class, 'Only an owner');

    $this->rules->assertCanGrant(SystemRole::Owner->permissions(), SystemRole::Owner->permissions(), roleIsOwner: true, actorIsOwner: true);
    $this->rules->assertCanRevoke(roleIsOwner: true, actorIsOwner: true);
});

test('an edit may keep permissions you lack but not add them', function () {
    $current = [Permission::ViewAudit, Permission::ManageRoles];

    $this->rules->assertCanEdit($this->admin, $current, [...$current, Permission::ViewUsers]);

    try {
        $this->rules->assertCanEdit([Permission::ManageRoles], [], [Permission::ExportAudit]);
        $this->fail('Adding a permission the actor lacks was accepted.');
    } catch (AccessDenied $denied) {
        expect($denied->replacements())->toBe(['permission' => 'Export audit history']);
    }
});

test('system roles are read-only', function () {
    $this->rules->assertCustom(isSystem: true);
})->throws(AccessDenied::class, 'System roles cannot be changed');

test('nobody acts on their own account', function () {
    $this->rules->assertNotSelf(7, 7);
})->throws(AccessDenied::class, 'your own account');

test('a held role cannot be deleted', function () {
    $this->rules->assertNotHeld(0);

    expect(fn () => $this->rules->assertNotHeld(2))->toThrow(AccessDenied::class, 'while :count people');
});

test('the last owner stays', function () {
    $this->rules->assertOwnerRemains(2);

    expect(fn () => $this->rules->assertOwnerRemains(1))->toThrow(AccessDenied::class, 'needs an owner');
});

test('nobody manages a person holding a permission they lack', function () {
    $this->rules->assertCanManage($this->admin, SystemRole::TrainingManager->permissions());

    expect(fn () => $this->rules->assertCanManage($this->admin, SystemRole::Owner->permissions()))
        ->toThrow(AccessDenied::class, 'holds permissions you do not have');
});
