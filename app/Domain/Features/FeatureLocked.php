<?php

declare(strict_types=1);

namespace App\Domain\Features;

use App\Domain\DomainException;

/**
 * An organization cannot change a flag the platform has locked (ORG-11).
 */
final class FeatureLocked extends DomainException
{
    public static function byPlatform(): self
    {
        return new self('The platform manages this feature. It cannot be changed here.');
    }
}
