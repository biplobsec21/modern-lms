<?php

declare(strict_types=1);

namespace App\Support\Features;

/**
 * What the platform has set for one flag: its default, and whether it is
 * locked for every organization (ORG-11).
 */
final readonly class PlatformSetting
{
    public function __construct(
        public bool $enabled,
        public bool $locked,
    ) {}
}
