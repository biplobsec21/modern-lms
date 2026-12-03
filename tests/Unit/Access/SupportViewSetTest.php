<?php

declare(strict_types=1);

use App\Enums\Permission;

/*
 * The fixed permission set of a support visit is view-only (PRV-16).
 */

it('holds viewing users, the permission matrix and the audit history', function () {
    expect(Permission::supportViewSet())->toBe([Permission::ViewUsers, Permission::ViewPermissionMatrix, Permission::ViewAudit]);
});

it('never holds a permission that changes, creates, deletes, exports or resets anything', function () {
    foreach (Permission::supportViewSet() as $permission) {
        expect($permission->value)->not->toMatch('/:(manage|create|update|delete|export|reset-password|cancel)$/');
    }
});
