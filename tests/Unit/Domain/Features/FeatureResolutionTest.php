<?php

declare(strict_types=1);

/*
 * The order in which a module's state is decided (ORG-11; openspec:
 * feature-flags, "Resolving the state of a module").
 */

use App\Domain\Features\FeatureResolution;
use App\Domain\Features\FeatureSource;

it('keeps a module that is not available off, whatever is stored', function () {
    $state = FeatureResolution::resolve(
        available: false,
        platformEnabled: true,
        platformLocked: true,
        organizationChoice: true,
        catalogueDefault: true,
    );

    expect($state->enabled)->toBeFalse()
        ->and($state->source)->toBe(FeatureSource::Unavailable)
        ->and($state->isLocked())->toBeFalse();
});

it('lets a platform lock win over the organization\'s choice', function (bool $platform, bool $choice) {
    $state = FeatureResolution::resolve(true, $platform, true, $choice, ! $platform);

    expect($state->enabled)->toBe($platform)
        ->and($state->source)->toBe(FeatureSource::PlatformLock)
        ->and($state->isLocked())->toBeTrue();
})->with([
    'locked off over a choice of on' => [false, true],
    'locked on over a choice of off' => [true, false],
]);

it('lets the organization\'s choice win over the platform default', function (bool $choice) {
    $state = FeatureResolution::resolve(true, ! $choice, false, $choice, ! $choice);

    expect($state->enabled)->toBe($choice)
        ->and($state->source)->toBe(FeatureSource::OrganizationChoice)
        ->and($state->isLocked())->toBeFalse();
})->with([true, false]);

it('lets the platform default win over the catalogue default', function (bool $platform) {
    $state = FeatureResolution::resolve(true, $platform, false, null, ! $platform);

    expect($state->enabled)->toBe($platform)
        ->and($state->source)->toBe(FeatureSource::PlatformDefault);
})->with([true, false]);

it('uses the catalogue default when nobody has set the flag', function (bool $default) {
    $state = FeatureResolution::resolve(true, null, false, null, $default);

    expect($state->enabled)->toBe($default)
        ->and($state->source)->toBe(FeatureSource::CatalogueDefault);
})->with([true, false]);
