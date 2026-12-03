<?php

declare(strict_types=1);

namespace App\Support\Audit;

use Carbon\CarbonImmutable;

/**
 * What one retention run removed (AUD-05, AUD-09).
 */
final readonly class RetentionResult
{
    public function __construct(
        public CarbonImmutable $organizationCutoff,
        public CarbonImmutable $platformCutoff,
        public int $organizationRemoved,
        public int $platformRemoved,
    ) {}
}
