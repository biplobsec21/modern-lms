<?php

declare(strict_types=1);

namespace App\Domain\Features;

/**
 * Where the state of a module comes from for one organization (ORG-11).
 */
enum FeatureSource: string
{
    /** The platform does not contain the module yet: always off. */
    case Unavailable = 'unavailable';
    /** The platform locked the flag: its state applies to every organization. */
    case PlatformLock = 'platform-lock';
    case OrganizationChoice = 'organization-choice';
    case PlatformDefault = 'platform-default';
    case CatalogueDefault = 'catalogue-default';
}
