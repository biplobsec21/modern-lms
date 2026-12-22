<?php

declare(strict_types=1);

/*
 * An organization's own choice for a module (ORG-11, AUD-06; openspec:
 * feature-flags, "Organization choice", "Locked and platform-only flags
 * cannot be changed by organizations"; audit-log, "Feature flag changes are
 * audited").
 */

use App\Actions\Features\SetOrganizationFeature;
use App\Domain\Features\FeatureLocked;
use App\Domain\Features\FeatureNotOffered;
use App\Enums\AuditAction;
use App\Enums\Feature;
use App\Models\Organization;
use App\Models\OrganizationFeatureFlag;
use App\Support\Audit\AuditKeyMissing;

require_once __DIR__.'/Support.php';
require_once __DIR__.'/../Users/Support.php';

beforeEach(function () {
    ['organization' => $this->organization, 'owner' => $this->owner] = organizationWithStaff();
    $this->other = Organization::factory()->create();

    availableFeatures(Feature::DirectMessaging, Feature::RetrievalPractice);
});

function setOrganizationFeature(Feature $feature, bool $enabled): void
{
    app(SetOrganizationFeature::class)->handle(test()->owner, test()->organization, $feature, $enabled);
}

it('switches a module on for that organization only', function () {
    setOrganizationFeature(Feature::DirectMessaging, true);

    expect(featureEnabled(Feature::DirectMessaging, $this->organization))->toBeTrue()
        ->and(featureEnabled(Feature::DirectMessaging, $this->other))->toBeFalse()
        ->and(storedChoice($this->organization, Feature::DirectMessaging))->toBeTrue()
        ->and(storedChoice($this->other, Feature::DirectMessaging))->toBeNull();
});

it('records the owner, the flag and the state before and after', function () {
    setOrganizationFeature(Feature::DirectMessaging, true);

    $entry = auditEntries($this->organization, AuditAction::FeatureChanged)->sole();

    expect($entry->actor_id)->toBe($this->owner->id)
        ->and($entry->subject_type)->toBe('feature')
        ->and($entry->subject_public_id)->toBe('direct-messaging')
        ->and($entry->subject_label)->toBe('Direct messaging')
        ->and($entry->changes)->toBe([
            'state' => ['from' => 'off', 'to' => 'on'],
            'set_by' => ['from' => 'catalogue-default', 'to' => 'organization-choice'],
        ])
        ->and(auditEntries($this->other))->toHaveCount(0)
        ->and(platformAuditEntries(AuditAction::PlatformFeatureChanged))->toHaveCount(0);

    setOrganizationFeature(Feature::DirectMessaging, false);

    expect(auditEntries($this->organization, AuditAction::FeatureChanged)->last()->changes)
        ->toBe(['state' => ['from' => 'on', 'to' => 'off']]);
});

it('switches off a module that is on by default', function () {
    expect(featureEnabled(Feature::RetrievalPractice, $this->organization))->toBeTrue();

    setOrganizationFeature(Feature::RetrievalPractice, false);

    expect(featureEnabled(Feature::RetrievalPractice, $this->organization))->toBeFalse();
});

it('changes and records nothing when the organization has already chosen that state', function () {
    setOrganizationFeature(Feature::DirectMessaging, true);
    setOrganizationFeature(Feature::DirectMessaging, true);

    expect(auditEntries($this->organization, AuditAction::FeatureChanged))->toHaveCount(1)
        ->and(withinOrganization($this->organization, fn () => OrganizationFeatureFlag::query()->count()))->toBe(1);
});

it('refuses a flag the platform has locked and keeps the earlier choice', function () {
    setOrganizationFeature(Feature::DirectMessaging, true);
    platformFlag(Feature::DirectMessaging, enabled: false, locked: true);

    expect(fn () => setOrganizationFeature(Feature::DirectMessaging, false))
        ->toThrow(FeatureLocked::class, 'The platform manages this feature. It cannot be changed here.');

    expect(storedChoice($this->organization, Feature::DirectMessaging))->toBeTrue()
        ->and(featureEnabled(Feature::DirectMessaging, $this->organization))->toBeFalse()
        ->and(auditEntries($this->organization, AuditAction::FeatureChanged))->toHaveCount(1);
});

it('refuses a module that is not available, and the platform-only flag', function (Feature $feature) {
    availableFeatures(Feature::DirectMessaging, Feature::PlanBilling);

    expect(fn () => setOrganizationFeature($feature, true))->toThrow(FeatureNotOffered::class);

    expect(storedChoice($this->organization, $feature))->toBeNull()
        ->and(auditEntries($this->organization, AuditAction::FeatureChanged))->toHaveCount(0);
})->with([
    'not built yet' => Feature::Gamification,
    'platform only' => Feature::PlanBilling,
]);

it('leaves neither a choice nor an entry when the change fails', function () {
    // The entry cannot be written, so the change it belongs to is rolled back.
    config(['audit.keys' => []]);

    expect(fn () => setOrganizationFeature(Feature::DirectMessaging, true))
        ->toThrow(AuditKeyMissing::class);

    expect(storedChoice($this->organization, Feature::DirectMessaging))->toBeNull();
});
