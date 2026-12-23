<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\Role;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../Users/Support.php';

/*
 * The roles pages and their routes (ROL-01, ROL-03, ROL-12).
 */

beforeEach(function () {
    $this->withoutVite();

    ['organization' => $this->organization, 'owner' => $this->owner, 'admin' => $this->admin, 'member' => $this->member] = organizationWithStaff();
    $this->auditor = customRole($this->organization, 'Auditor', [Permission::ViewAudit]);
});

it('lists templates first, then custom roles, with holders', function () {
    grantRole($this->member, $this->organization, $this->auditor);

    $response = $this->actingAs($this->owner)
        ->get(route('organization.roles.index', ['organization' => $this->organization]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('organizations/roles/index', false)
            ->has('roles', count(SystemRole::cases()) + 1)
            ->where('roles.0.name', 'Owner')
            ->where('roles.0.system', true)
            ->where('roles.0.holders', 1)
            ->where('roles.0.canEdit', false)
            ->where('can', ['create' => true, 'viewMatrix' => true]));

    $custom = collect($response->inertiaProps('roles'))->last();

    expect($custom)->toBe([
        'id' => $this->auditor->public_id,
        'name' => 'Auditor',
        'system' => false,
        'permissions' => ['audit:view'],
        'holders' => 1,
        'canEdit' => true,
    ]);
});

it('shows the list and the matrix, read only, to an administrator', function () {
    $this->actingAs($this->admin)
        ->get(route('organization.roles.index', ['organization' => $this->organization]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can', ['create' => false, 'viewMatrix' => true])
            ->where('roles.'.count(SystemRole::cases()).'.canEdit', false));

    $this->actingAs($this->admin)
        ->get(route('organization.roles.matrix', ['organization' => $this->organization]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('organizations/roles/matrix', false)
            ->has('roles', count(SystemRole::cases()) + 1)
            ->has('catalogue', 6)
            ->where('catalogue.4.key', 'curriculum')
            ->where('catalogue.5.permissions.0.key', 'audit:view'));

    $this->actingAs($this->admin)->get(route('organization.roles.create', ['organization' => $this->organization]))->assertForbidden();
    $this->actingAs($this->admin)->get(route('organization.roles.edit', ['organization' => $this->organization, 'role' => $this->auditor]))->assertForbidden();
});

it('refuses every roles page to a member without the permissions', function () {
    $organization = ['organization' => $this->organization];

    $this->actingAs($this->member)->get(route('organization.roles.index', $organization))->assertForbidden();
    $this->actingAs($this->member)->get(route('organization.roles.matrix', $organization))->assertForbidden();
    $this->actingAs($this->member)->get(route('organization.roles.create', $organization))->assertForbidden();
    $this->actingAs($this->member)->post(route('organization.roles.store', $organization), ['name' => 'Mine', 'permissions' => []])->assertForbidden();
    $this->actingAs($this->member)->put(route('organization.roles.update', [...$organization, 'role' => $this->auditor]), ['name' => 'Mine', 'permissions' => []])->assertForbidden();
    $this->actingAs($this->member)->delete(route('organization.roles.destroy', [...$organization, 'role' => $this->auditor]))->assertForbidden();

    expect(Role::query()->where('organization_id', $this->organization->id)->pluck('name')->all())->toBe(['Auditor']);
});

it('creates a custom role, optionally starting from another role', function () {
    $this->actingAs($this->owner)
        ->get(route('organization.roles.create', ['organization' => $this->organization, 'from' => roleTemplate(SystemRole::TrainingManager)->public_id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('organizations/roles/create', false)
            ->where('from.permissions', ['period:manage', 'user:view', 'access:view-matrix', 'course:view', 'course:author', 'course:manage', 'course:publish', 'program:manage', 'resource:view', 'resource:author', 'resource:manage'])
            ->where('catalogue.3.permissions.1.key', 'role:manage')
            ->where('catalogue.3.permissions.1.separate', true)
            ->where('catalogue.3.permissions.1.held', true));

    $this->actingAs($this->owner)
        ->post(route('organization.roles.store', ['organization' => $this->organization]), [
            'name' => 'Registrar',
            'permissions' => ['user:view', 'user:create'],
        ])
        ->assertRedirect(route('organization.roles.index', ['organization' => $this->organization]))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Role created.']);

    expect(Role::query()->where('organization_id', $this->organization->id)->where('name', 'Registrar')->sole()->permissions->pluck('name')->sort()->values()->all())
        ->toBe(['user:create', 'user:view']);
});

it('gives field errors for an invalid role', function (array $payload, string $field) {
    $this->actingAs($this->owner)
        ->post(route('organization.roles.store', ['organization' => $this->organization]), $payload)
        ->assertSessionHasErrors($field);

    expect(Role::query()->where('organization_id', $this->organization->id)->count())->toBe(1);
})->with([
    'missing name' => [['name' => '', 'permissions' => []], 'name'],
    'taken name' => [['name' => 'auditor', 'permissions' => []], 'name'],
    'system name' => [['name' => 'Owner', 'permissions' => []], 'name'],
    'unknown permission' => [['name' => 'Everything', 'permissions' => ['everything:do']], 'permissions.0'],
    'no permissions field' => [['name' => 'Empty'], 'permissions'],
]);

it('updates and deletes a custom role', function () {
    $this->actingAs($this->owner)
        ->put(route('organization.roles.update', ['organization' => $this->organization, 'role' => $this->auditor]), [
            'name' => 'Senior auditor',
            'permissions' => ['audit:view', 'audit:export'],
        ])
        ->assertRedirect(route('organization.roles.index', ['organization' => $this->organization]));

    expect($this->auditor->fresh()->name)->toBe('Senior auditor');

    $this->actingAs($this->owner)
        ->delete(route('organization.roles.destroy', ['organization' => $this->organization, 'role' => $this->auditor]))
        ->assertRedirect(route('organization.roles.index', ['organization' => $this->organization]));

    expect(Role::query()->whereKey($this->auditor->id)->exists())->toBeFalse()
        ->and(auditEntries($this->organization)->pluck('action')->all())->toBe(['role.updated', 'role.deleted']);
});

it('refuses opening, editing or deleting a system template', function () {
    $teacher = roleTemplate(SystemRole::Teacher);

    $this->actingAs($this->owner)->get(route('organization.roles.edit', ['organization' => $this->organization, 'role' => $teacher]))->assertForbidden();
    $this->actingAs($this->owner)->put(route('organization.roles.update', ['organization' => $this->organization, 'role' => $teacher]), ['name' => 'Tutor', 'permissions' => []])->assertForbidden();
    $this->actingAs($this->owner)->delete(route('organization.roles.destroy', ['organization' => $this->organization, 'role' => $teacher]))->assertForbidden();

    expect($teacher->fresh()->name)->toBe('teacher');
});

it('refuses deleting a held role with a message', function () {
    grantRole($this->member, $this->organization, $this->auditor);

    $this->actingAs($this->owner)
        ->deleteJson(route('organization.roles.destroy', ['organization' => $this->organization, 'role' => $this->auditor]))
        ->assertConflict()
        ->assertExactJson(['message' => 'This role cannot be deleted while 1 people hold it.']);

    expect(auditEntries($this->organization, AuditAction::RoleDeleted))->toBeEmpty();
});

it('answers not found for another organization\'s custom role on every role route', function () {
    ['organization' => $other] = organizationWithStaff('Other Org');
    $foreign = customRole($other, 'Foreign auditor', [Permission::ViewAudit]);
    $address = ['organization' => $this->organization, 'role' => $foreign->public_id];

    $this->actingAs($this->owner)->get(route('organization.roles.edit', $address))->assertNotFound();
    $this->actingAs($this->owner)->put(route('organization.roles.update', $address), ['name' => 'Taken over', 'permissions' => []])->assertNotFound();
    $this->actingAs($this->owner)->delete(route('organization.roles.destroy', $address))->assertNotFound();
    $this->actingAs($this->owner)->delete(route('users.roles.destroy', [...$address, 'user' => $this->member]))->assertNotFound();

    // Starting a new role from it shows nothing of it.
    $this->actingAs($this->owner)
        ->get(route('organization.roles.create', ['organization' => $this->organization, 'from' => $foreign->public_id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('from', null));

    expect($foreign->fresh()->name)->toBe('Foreign auditor');
})->group('isolation');

it('gives nothing in organization B for a role granted in organization A', function () {
    ['organization' => $other, 'owner' => $otherOwner] = organizationWithStaff('Other Org');
    $other->addMember($this->member, SystemRole::Learner);
    grantRole($this->member, $this->organization, customRole($this->organization, 'Registrar', [Permission::ViewUsers]));

    $this->actingAs($this->member)->get(route('users.index', ['organization' => $this->organization]))->assertOk();
    $this->actingAs($this->member)->get(route('users.index', ['organization' => $other]))->assertForbidden();

    expect(heldRoleNames($this->member, $other))->toBe(['learner'])
        ->and($otherOwner->id)->not->toBe($this->member->id);
})->group('isolation');
