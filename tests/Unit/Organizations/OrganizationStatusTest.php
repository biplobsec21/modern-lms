<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Enums\OrganizationStatus;

/*
 * The status changes a platform administrator may make (ORG-01).
 */

it('allows exactly the listed transitions', function (OrganizationStatus $from, OrganizationStatus $to, bool $allowed) {
    expect($from->canMoveTo($to))->toBe($allowed);
})->with([
    'active to suspended' => [OrganizationStatus::Active, OrganizationStatus::Suspended, true],
    'active to archived' => [OrganizationStatus::Active, OrganizationStatus::Archived, true],
    'active to active' => [OrganizationStatus::Active, OrganizationStatus::Active, false],
    'suspended to active' => [OrganizationStatus::Suspended, OrganizationStatus::Active, true],
    'suspended to archived' => [OrganizationStatus::Suspended, OrganizationStatus::Archived, true],
    'suspended to suspended' => [OrganizationStatus::Suspended, OrganizationStatus::Suspended, false],
    'archived to active' => [OrganizationStatus::Archived, OrganizationStatus::Active, true],
    'archived to suspended' => [OrganizationStatus::Archived, OrganizationStatus::Suspended, false],
    'archived to archived' => [OrganizationStatus::Archived, OrganizationStatus::Archived, false],
]);

it('needs a reason to suspend or archive, not to reactivate', function () {
    expect(OrganizationStatus::Suspended->needsReason())->toBeTrue()
        ->and(OrganizationStatus::Archived->needsReason())->toBeTrue()
        ->and(OrganizationStatus::Active->needsReason())->toBeFalse();
});

it('records each change under its own organization action', function () {
    expect(OrganizationStatus::Suspended->auditAction())->toBe(AuditAction::OrganizationSuspended)
        ->and(OrganizationStatus::Archived->auditAction())->toBe(AuditAction::OrganizationArchived)
        ->and(OrganizationStatus::Active->auditAction())->toBe(AuditAction::OrganizationReactivated)
        ->and(AuditAction::OrganizationSuspended->isPlatform())->toBeFalse();
});
