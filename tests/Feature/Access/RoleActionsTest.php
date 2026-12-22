<?php

declare(strict_types=1);

use App\Actions\Access\CreateRole;
use App\Actions\Access\DeleteRole;
use App\Actions\Access\GrantRole;
use App\Actions\Access\RevokeRole;
use App\Actions\Access\UpdateRole;
use App\Domain\Access\AccessDenied;
use App\Domain\Access\RoleNameTaken;
use App\Enums\AuditAction;
use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\Invitation;
use App\Models\Role;
use App\Support\Access\Access;

require_once __DIR__.'/../Users/Support.php';

/*
 * Custom roles and role assignments (ROL-03, ROL-06, ROL-09, ROL-13).
 */

beforeEach(function () {
    ['organization' => $this->organization, 'owner' => $this->owner, 'admin' => $this->admin, 'member' => $this->member] = organizationWithStaff();
});

// --- Custom roles -------------------------------------------------------------

it('creates a custom role and records its name and permissions', function () {
    $role = app(CreateRole::class)->handle($this->owner, $this->organization, '  Auditor ', [Permission::ExportAudit, Permission::ViewAudit]);

    expect($role->name)->toBe('Auditor')
        ->and($role->organization_id)->toBe($this->organization->id)
        ->and($role->isSystem())->toBeFalse();

    $entry = auditEntries($this->organization, AuditAction::RoleCreated)->sole();

    expect($entry->subject_type)->toBe('role')
        ->and($entry->subject_public_id)->toBe($role->public_id)
        ->and($entry->changes)->toBe([
            'name' => ['from' => null, 'to' => 'Auditor'],
            'permissions' => ['from' => null, 'to' => ['audit:export', 'audit:view']],
        ]);
});

it('refuses a custom role holding a permission the actor lacks', function () {
    expect(fn () => app(CreateRole::class)->handle($this->admin, $this->organization, 'Role manager', [Permission::ManageRoles]))
        ->toThrow(AccessDenied::class, 'You cannot grant the permission ":permission", because you do not hold it.');

    expect(Role::query()->where('organization_id', $this->organization->id)->count())->toBe(0)
        ->and(auditEntries($this->organization))->toBeEmpty();
});

it('refuses a duplicate or a system role name', function (string $name, string $message) {
    customRole($this->organization, 'Auditor', [Permission::ViewAudit]);

    expect(fn () => app(CreateRole::class)->handle($this->owner, $this->organization, $name, []))
        ->toThrow(RoleNameTaken::class, $message);
})->with([
    'same name, other case' => ['auditor', 'This organization already has a role with that name.'],
    'template key' => ['teacher', 'That name belongs to a system role. Choose another name.'],
    'template label' => ['Training Manager', 'That name belongs to a system role. Choose another name.'],
]);

it('lets two organizations use the same custom role name', function () {
    ['organization' => $other, 'owner' => $otherOwner] = organizationWithStaff('Other Org');

    customRole($this->organization, 'Auditor', [Permission::ViewAudit]);

    expect(app(CreateRole::class)->handle($otherOwner, $other, 'Auditor', [Permission::ViewAudit])->organization_id)->toBe($other->id);
});

it('updates a custom role, which holders feel on their next check', function () {
    $auditor = customRole($this->organization, 'Auditor', [Permission::ViewAudit]);
    grantRole($this->member, $this->organization, $auditor);

    app(UpdateRole::class)->handle($this->owner, $this->organization, $auditor, 'Auditor', [Permission::ViewAudit, Permission::ExportAudit]);

    expect(app(Access::class)->allows($this->member, Permission::ExportAudit, $this->organization))->toBeTrue()
        ->and(auditEntries($this->organization, AuditAction::RoleUpdated)->sole()->changes)->toBe([
            'permissions' => ['from' => ['audit:view'], 'to' => ['audit:export', 'audit:view']],
        ]);
});

it('keeps permissions the actor lacks that the role already had, but adds none', function () {
    $manager = customRole($this->organization, 'Role manager', [Permission::ManageRoles]);

    // Renaming keeps role:manage, which the administrator does not hold.
    app(UpdateRole::class)->handle($this->admin, $this->organization, $manager, 'Access manager', [Permission::ManageRoles]);

    expect($manager->fresh()->name)->toBe('Access manager');

    $auditor = customRole($this->organization, 'Auditor', [Permission::ViewAudit]);

    expect(fn () => app(UpdateRole::class)->handle($this->admin, $this->organization, $auditor, 'Auditor', [Permission::ViewAudit, Permission::ManageRoles]))
        ->toThrow(AccessDenied::class);
});

it('records nothing when an update changes nothing', function () {
    $auditor = customRole($this->organization, 'Auditor', [Permission::ViewAudit]);

    app(UpdateRole::class)->handle($this->owner, $this->organization, $auditor, 'Auditor', [Permission::ViewAudit]);

    expect(auditEntries($this->organization, AuditAction::RoleUpdated))->toBeEmpty();
});

it('refuses editing or deleting a system template', function () {
    $teacher = roleTemplate(SystemRole::Teacher);
    $before = $teacher->permissions->pluck('name')->all();

    expect(fn () => app(UpdateRole::class)->handle($this->owner, $this->organization, $teacher, 'Teacher', [Permission::ViewAudit]))
        ->toThrow(AccessDenied::class, 'System roles cannot be changed or deleted.');

    expect(fn () => app(DeleteRole::class)->handle($this->owner, $this->organization, roleTemplate(SystemRole::Observer)))
        ->toThrow(AccessDenied::class, 'System roles cannot be changed or deleted.');

    expect($teacher->fresh()->permissions->pluck('name')->all())->toBe($before)
        ->and($before)->not->toContain(Permission::ViewAudit->value);
});

it('refuses acting on another organization\'s custom role', function () {
    ['organization' => $other] = organizationWithStaff('Other Org');
    $foreign = customRole($other, 'Auditor', [Permission::ViewAudit]);

    expect(fn () => app(UpdateRole::class)->handle($this->owner, $this->organization, $foreign, 'Mine', []))
        ->toThrow(AccessDenied::class, 'That role does not exist in this organization.')
        ->and(fn () => app(DeleteRole::class)->handle($this->owner, $this->organization, $foreign))
        ->toThrow(AccessDenied::class, 'That role does not exist in this organization.')
        ->and(fn () => app(GrantRole::class)->handle($this->owner, $this->organization, $this->member, $foreign))
        ->toThrow(AccessDenied::class, 'That role does not exist in this organization.');
});

it('deletes a custom role nobody holds and records it', function () {
    $auditor = customRole($this->organization, 'Auditor', [Permission::ViewAudit]);

    app(DeleteRole::class)->handle($this->owner, $this->organization, $auditor);

    expect(Role::query()->whereKey($auditor->id)->exists())->toBeFalse()
        ->and(auditEntries($this->organization, AuditAction::RoleDeleted)->sole()->changes)->toBe([
            'name' => ['from' => 'Auditor', 'to' => null],
            'permissions' => ['from' => ['audit:view'], 'to' => null],
        ]);
});

it('refuses deleting a role someone holds or a pending invitation offers', function () {
    $auditor = customRole($this->organization, 'Auditor', [Permission::ViewAudit]);
    grantRole($this->member, $this->organization, $auditor);

    expect(fn () => app(DeleteRole::class)->handle($this->owner, $this->organization, $auditor))
        ->toThrow(AccessDenied::class, 'This role cannot be deleted while :count people hold it.');

    revokeRoles($this->member, $this->organization);
    Invitation::factory()->create(['organization_id' => $this->organization->id, 'invited_by' => $this->owner->id, 'role_id' => $auditor->id]);

    expect(fn () => app(DeleteRole::class)->handle($this->owner, $this->organization, $auditor))
        ->toThrow(AccessDenied::class, 'This role cannot be deleted while :count pending invitations offer it.');

    expect(Role::query()->whereKey($auditor->id)->exists())->toBeTrue()
        ->and(auditEntries($this->organization, AuditAction::RoleDeleted))->toBeEmpty();
});

// --- Grants -------------------------------------------------------------------

it('refuses granting a role already held, to yourself, or by a non-owner for the owner role', function () {
    expect(fn () => app(GrantRole::class)->handle($this->admin, $this->organization, $this->member, roleTemplate(SystemRole::Learner)))
        ->toThrow(AccessDenied::class, 'This person already holds that role.')
        ->and(fn () => app(GrantRole::class)->handle($this->admin, $this->organization, $this->admin, roleTemplate(SystemRole::Teacher)))
        ->toThrow(AccessDenied::class, 'You cannot do this to your own account.')
        ->and(fn () => app(GrantRole::class)->handle($this->admin, $this->organization, $this->member, roleTemplate(SystemRole::Owner)))
        ->toThrow(AccessDenied::class, 'Only an owner can grant or revoke the owner role.');

    expect(auditEntries($this->organization))->toBeEmpty();
});

it('refuses revoking the last owner, or a role not held', function () {
    expect(fn () => app(RevokeRole::class)->handle($this->owner, $this->organization, $this->owner, roleTemplate(SystemRole::Owner)))
        ->toThrow(AccessDenied::class, 'The organization needs an owner. Make someone else an owner first.')
        ->and(fn () => app(RevokeRole::class)->handle($this->admin, $this->organization, $this->member, roleTemplate(SystemRole::Teacher)))
        ->toThrow(AccessDenied::class, 'This person does not hold that role.');

    expect(heldRoleNames($this->owner, $this->organization))->toBe(['owner']);
});

it('refuses an administrator revoking the owner role', function () {
    $second = organizationUser($this->organization, SystemRole::Owner);

    expect(fn () => app(RevokeRole::class)->handle($this->admin, $this->organization, $second, roleTemplate(SystemRole::Owner)))
        ->toThrow(AccessDenied::class);

    expect(heldRoleNames($second, $this->organization))->toBe(['owner']);
});
