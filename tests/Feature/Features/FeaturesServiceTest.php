<?php

declare(strict_types=1);

/*
 * Resolving a module's state from the stored flags (ORG-11; openspec:
 * feature-flags, "Availability of a module", "Platform default and lock",
 * "Organization choice", "Resolving the state of a module").
 */

use App\Domain\Features\FeatureSource;
use App\Enums\Feature;
use App\Models\Organization;
use App\Models\OrganizationFeatureFlag;
use App\Support\Features\Features;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    $this->organization = Organization::factory()->create();
    $this->other = Organization::factory()->create();
});

it('keeps every module off while none is available, whatever is stored', function () {
    platformFlag(Feature::Gamification, enabled: true, locked: true);
    organizationFlag($this->organization, Feature::Gamification, true);

    expect(app(Features::class)->enabledFor($this->organization))->toBe([])
        ->and(app(Features::class)->state(Feature::Gamification, $this->organization)->source)->toBe(FeatureSource::Unavailable)
        // On by default in the catalogue, and still off.
        ->and(featureEnabled(Feature::RetrievalPractice, $this->organization))->toBeFalse();
});

it('applies a prepared lock as soon as the module is available', function () {
    platformFlag(Feature::AiFeatures, enabled: false, locked: true);
    organizationFlag($this->organization, Feature::AiFeatures, true);

    availableFeatures(Feature::AiFeatures);

    $state = app(Features::class)->state(Feature::AiFeatures, $this->organization);

    expect($state->enabled)->toBeFalse()
        ->and($state->isLocked())->toBeTrue();
});

it('uses the catalogue default when nobody has set an available flag', function () {
    availableFeatures(Feature::RetrievalPractice, Feature::Gamification);

    expect(featureEnabled(Feature::RetrievalPractice, $this->organization))->toBeTrue()
        ->and(featureEnabled(Feature::Gamification, $this->organization))->toBeFalse()
        ->and(app(Features::class)->state(Feature::Gamification, $this->organization)->source)->toBe(FeatureSource::CatalogueDefault);
});

it('gives the platform default to every organization that has not chosen', function () {
    availableFeatures(Feature::Gamification);
    organizationFlag($this->other, Feature::Gamification, false);

    platformFlag(Feature::Gamification, enabled: true);

    expect(featureEnabled(Feature::Gamification, $this->organization))->toBeTrue()
        ->and(app(Features::class)->state(Feature::Gamification, $this->organization)->source)->toBe(FeatureSource::PlatformDefault)
        ->and(featureEnabled(Feature::Gamification, $this->other))->toBeFalse();
});

it('switches a locked flag off in every organization, including one that chose on', function () {
    availableFeatures(Feature::AiFeatures);
    organizationFlag($this->organization, Feature::AiFeatures, true);

    platformFlag(Feature::AiFeatures, enabled: false, locked: true);

    expect(featureEnabled(Feature::AiFeatures, $this->organization))->toBeFalse()
        ->and(featureEnabled(Feature::AiFeatures, $this->other))->toBeFalse();
});

it('keeps an organization\'s choice when the platform default changes later', function () {
    availableFeatures(Feature::DirectMessaging);
    organizationFlag($this->organization, Feature::DirectMessaging, true);

    platformFlag(Feature::DirectMessaging, enabled: false);

    $state = app(Features::class)->state(Feature::DirectMessaging, $this->organization);

    expect($state->enabled)->toBeTrue()
        ->and($state->source)->toBe(FeatureSource::OrganizationChoice);
});

it('applies the organization\'s earlier choice again when a lock is removed', function () {
    availableFeatures(Feature::DirectMessaging);
    organizationFlag($this->organization, Feature::DirectMessaging, true);
    platformFlag(Feature::DirectMessaging, enabled: false, locked: true);

    expect(featureEnabled(Feature::DirectMessaging, $this->organization))->toBeFalse();

    platformFlag(Feature::DirectMessaging, enabled: false, locked: false);

    expect(featureEnabled(Feature::DirectMessaging, $this->organization))->toBeTrue();
});

it('confines a choice to its own organization', function () {
    availableFeatures(Feature::DirectMessaging);
    organizationFlag($this->organization, Feature::DirectMessaging, true);

    expect(app(Features::class)->enabledFor($this->organization))->toBe([Feature::DirectMessaging])
        ->and(app(Features::class)->enabledFor($this->other))->toBe([]);
});

it('never gives a platform-only flag an organization level', function () {
    availableFeatures(Feature::PlanBilling);
    organizationFlag($this->organization, Feature::PlanBilling, true);

    expect(featureEnabled(Feature::PlanBilling, $this->organization))->toBeFalse()
        ->and(app(Features::class)->isOfferedToOrganizations(Feature::PlanBilling))->toBeFalse();

    platformFlag(Feature::PlanBilling, enabled: true);

    expect(featureEnabled(Feature::PlanBilling, $this->organization))->toBeTrue();
});

it('ignores a stored row whose key is no longer in the catalogue', function () {
    availableFeatures(Feature::Gamification);

    DB::table('platform_feature_flags')->insert(['feature' => 'retired-module', 'enabled' => true, 'locked' => true, 'created_at' => now(), 'updated_at' => now()]);
    DB::table('organization_feature_flags')->insert(['organization_id' => $this->organization->id, 'feature' => 'retired-module', 'enabled' => true, 'created_at' => now(), 'updated_at' => now()]);
    app(Features::class)->flush();

    expect(app(Features::class)->enabledFor($this->organization))->toBe([]);
});

it('reads each table once however often it is asked', function () {
    availableFeatures(Feature::Gamification, Feature::AiFeatures);
    platformFlag(Feature::Gamification, enabled: true);

    $queries = [];
    DB::listen(function ($query) use (&$queries) {
        if (str_contains($query->sql, 'feature_flags')) {
            $queries[] = $query->sql;
        }
    });

    $features = app(Features::class);
    $features->enabled(Feature::Gamification, $this->organization);
    $features->enabled(Feature::AiFeatures, $this->organization);
    $features->enabledFor($this->organization);
    $features->state(Feature::Gamification, $this->organization);

    expect($queries)->toHaveCount(2);
});

it('allows the same key in two organizations and refuses it twice in one', function () {
    organizationFlag($this->organization, Feature::Gamification, true);
    organizationFlag($this->other, Feature::Gamification, false);

    expect(fn () => OrganizationFeatureFlag::factory()->create(['organization_id' => $this->organization->id, 'feature' => Feature::Gamification]))
        ->toThrow(UniqueConstraintViolationException::class);
});
