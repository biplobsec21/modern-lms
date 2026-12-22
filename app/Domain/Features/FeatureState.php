<?php

declare(strict_types=1);

namespace App\Domain\Features;

/**
 * Whether a module is on for one organization, and why (ORG-11).
 */
final readonly class FeatureState
{
    public function __construct(
        public bool $enabled,
        public FeatureSource $source,
    ) {}

    /**
     * A locked flag cannot be changed by the organization.
     */
    public function isLocked(): bool
    {
        return $this->source === FeatureSource::PlatformLock;
    }
}
