<?php

declare(strict_types=1);

use App\Enums\Feature;
use App\Models\Organization;
use App\Models\OrganizationFeatureFlag;
use App\Models\PlatformFeatureFlag;
use App\Support\Features\Features;

/**
 * Mark modules as built. No real module is available yet, so tests name the
 * ones they exercise (design decision 3).
 */
function availableFeatures(Feature ...$features): void
{
    config()->set('lms.features.available', array_map(fn (Feature $feature) => $feature->value, $features));

    app(Features::class)->flush();
}

function platformFlag(Feature $feature, bool $enabled, bool $locked = false): PlatformFeatureFlag
{
    $flag = PlatformFeatureFlag::query()->updateOrCreate(['feature' => $feature->value], ['enabled' => $enabled, 'locked' => $locked]);

    app(Features::class)->flush();

    return $flag;
}

function organizationFlag(Organization $organization, Feature $feature, bool $enabled): OrganizationFeatureFlag
{
    $flag = OrganizationFeatureFlag::factory()->create([
        'organization_id' => $organization->id,
        'feature' => $feature,
        'enabled' => $enabled,
    ]);

    app(Features::class)->flush();

    return $flag;
}

function featureEnabled(Feature $feature, Organization $organization): bool
{
    return app(Features::class)->enabled($feature, $organization);
}

/**
 * The organization's stored choice, or null when it never chose.
 */
function storedChoice(Organization $organization, Feature $feature): ?bool
{
    return withinOrganization($organization, fn () => OrganizationFeatureFlag::query()->where('feature', $feature->value)->value('enabled'));
}
