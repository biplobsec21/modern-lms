<?php

declare(strict_types=1);

/*
 * The permission and the audit actions of feature flags (ORG-11, AUD-06;
 * openspec: feature-flags, "Organization choice"; audit-log, "Feature flag
 * changes are audited").
 */

use App\Enums\AuditAction;
use App\Enums\AuditActionGroup;
use App\Enums\Feature;
use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Support\Audit\AuditSubject;

it('gives "manage features" to the owner and administrator templates only', function () {
    expect(Permission::ManageFeatures->heldBy())->toBe([SystemRole::Owner, SystemRole::Administrator])
        ->and(Permission::ManageFeatures->isSeparate())->toBeFalse();

    foreach (SystemRole::cases() as $role) {
        $held = roleTemplate($role)->permissions->pluck('name')->contains(Permission::ManageFeatures->value);

        expect($held)->toBe(in_array($role, [SystemRole::Owner, SystemRole::Administrator], true), $role->value);
    }
});

it('keeps "manage features" out of a support visit', function () {
    expect(Permission::supportViewSet())->not->toContain(Permission::ManageFeatures);
});

it('files an organization\'s change in its own history and a platform change in the platform history', function () {
    expect(AuditAction::FeatureChanged->isPlatform())->toBeFalse()
        ->and(AuditAction::FeatureChanged->group())->toBe(AuditActionGroup::Features)
        ->and(AuditAction::PlatformFeatureChanged->isPlatform())->toBeTrue()
        ->and(AuditActionGroup::forOrganizations())->toContain(AuditActionGroup::Features);
});

it('names a flag by its key and label in an audit entry', function () {
    $subject = AuditSubject::forFeature(Feature::AiFeatures);

    expect([$subject->type, $subject->publicId, $subject->label])->toBe(['feature', 'ai-features', 'AI features']);
});
