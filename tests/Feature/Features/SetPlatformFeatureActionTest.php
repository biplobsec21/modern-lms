<?php

declare(strict_types=1);

/*
 * The platform default and lock of a module (ORG-11, AUD-06; openspec:
 * feature-flags, "Platform default and lock"; audit-log, "Feature flag
 * changes are audited").
 */

use App\Actions\Features\SetPlatformFeature;
use App\Enums\AuditAction;
use App\Enums\Feature;
use App\Models\Organization;
use App\Models\PlatformFeatureFlag;
use App\Models\User;
use App\Support\Audit\AuditKeyMissing;
use App\Support\Features\Features;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    $this->admin = User::factory()->platformAdministrator()->create();
    $this->organization = Organization::factory()->create();
});

function platformRow(Feature $feature): ?PlatformFeatureFlag
{
    return PlatformFeatureFlag::query()->where('feature', $feature->value)->first();
}

it('creates the row on the first change and updates it on the next', function () {
    app(SetPlatformFeature::class)->handle($this->admin, Feature::Gamification, true, false);

    expect(platformRow(Feature::Gamification)?->only(['enabled', 'locked']))->toBe(['enabled' => true, 'locked' => false]);

    app(SetPlatformFeature::class)->handle($this->admin, Feature::Gamification, false, true);

    expect(PlatformFeatureFlag::query()->count())->toBe(1)
        ->and(platformRow(Feature::Gamification)?->only(['enabled', 'locked']))->toBe(['enabled' => false, 'locked' => true]);
});

it('records the default and lock before and after in the platform history only', function () {
    app(SetPlatformFeature::class)->handle($this->admin, Feature::AiFeatures, false, true);

    $entry = platformAuditEntries(AuditAction::PlatformFeatureChanged)->sole();

    expect($entry->actor_id)->toBe($this->admin->id)
        ->and($entry->subject_type)->toBe('feature')
        ->and($entry->subject_public_id)->toBe('ai-features')
        ->and($entry->subject_label)->toBe('AI features')
        // The default was already off, so only the lock changed.
        ->and($entry->changes)->toBe(['locked' => ['from' => 'no', 'to' => 'yes']])
        ->and(auditEntries($this->organization))->toHaveCount(0);

    app(SetPlatformFeature::class)->handle($this->admin, Feature::AiFeatures, true, false);

    expect(platformAuditEntries(AuditAction::PlatformFeatureChanged)->last()->changes)->toBe([
        'default' => ['from' => 'off', 'to' => 'on'],
        'locked' => ['from' => 'yes', 'to' => 'no'],
    ]);
});

it('changes and records nothing when the values are already in force', function () {
    // The catalogue default of gamification is off, unlocked.
    app(SetPlatformFeature::class)->handle($this->admin, Feature::Gamification, false, false);

    expect(platformRow(Feature::Gamification))->toBeNull()
        ->and(platformAuditEntries(AuditAction::PlatformFeatureChanged))->toHaveCount(0);

    app(SetPlatformFeature::class)->handle($this->admin, Feature::Gamification, true, false);
    app(SetPlatformFeature::class)->handle($this->admin, Feature::Gamification, true, false);

    expect(platformAuditEntries(AuditAction::PlatformFeatureChanged))->toHaveCount(1);
});

it('leaves neither a row nor an entry when the change fails', function () {
    // The entry cannot be written, so the change it belongs to is rolled back.
    config(['audit.keys' => []]);

    expect(fn () => app(SetPlatformFeature::class)->handle($this->admin, Feature::Gamification, true, true))
        ->toThrow(AuditKeyMissing::class);

    expect(platformRow(Feature::Gamification))->toBeNull();
});

it('is seen by the same request straight away', function () {
    availableFeatures(Feature::Gamification);

    expect(featureEnabled(Feature::Gamification, $this->organization))->toBeFalse();

    app(SetPlatformFeature::class)->handle($this->admin, Feature::Gamification, true, false);

    expect(app(Features::class)->enabled(Feature::Gamification, $this->organization))->toBeTrue();
});

it('lets the platform prepare a module that is not built yet', function () {
    app(SetPlatformFeature::class)->handle($this->admin, Feature::Commerce, true, true);

    expect(platformRow(Feature::Commerce)?->locked)->toBeTrue()
        ->and(featureEnabled(Feature::Commerce, $this->organization))->toBeFalse();
});
