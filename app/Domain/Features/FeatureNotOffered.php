<?php

declare(strict_types=1);

namespace App\Domain\Features;

use App\Domain\DomainException;

/**
 * An organization can only switch a module the platform contains and that
 * is not kept for the platform alone (ORG-11).
 */
final class FeatureNotOffered extends DomainException
{
    public static function toOrganizations(): self
    {
        return new self('This feature is not available.');
    }
}
