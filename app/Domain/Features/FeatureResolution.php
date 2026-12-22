<?php

declare(strict_types=1);

namespace App\Domain\Features;

/**
 * The order in which the state of a module is decided for an organization
 * (ORG-11; openspec: feature-flags, "Resolving the state of a module"):
 *
 *  1. off when the platform does not contain the module yet;
 *  2. the platform's state when the platform locked the flag;
 *  3. the organization's own choice, when it made one;
 *  4. the platform default, when the platform set one;
 *  5. the catalogue default.
 *
 * Works on plain values, so it fails closed without a database: a module
 * that is not available is never on.
 */
final class FeatureResolution
{
    /**
     * @param  bool|null  $platformEnabled  null when the platform never set the flag
     * @param  bool|null  $organizationChoice  null when the organization never chose
     */
    public static function resolve(
        bool $available,
        ?bool $platformEnabled,
        bool $platformLocked,
        ?bool $organizationChoice,
        bool $catalogueDefault,
    ): FeatureState {
        if (! $available) {
            return new FeatureState(false, FeatureSource::Unavailable);
        }

        if ($platformLocked) {
            return new FeatureState($platformEnabled ?? $catalogueDefault, FeatureSource::PlatformLock);
        }

        if ($organizationChoice !== null) {
            return new FeatureState($organizationChoice, FeatureSource::OrganizationChoice);
        }

        if ($platformEnabled !== null) {
            return new FeatureState($platformEnabled, FeatureSource::PlatformDefault);
        }

        return new FeatureState($catalogueDefault, FeatureSource::CatalogueDefault);
    }
}
