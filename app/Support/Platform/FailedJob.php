<?php

declare(strict_types=1);

namespace App\Support\Platform;

use Carbon\CarbonImmutable;

/**
 * A failed job as the queues page shows it: never its payload or the
 * exception message, which can hold passcodes, numbers and names.
 */
final readonly class FailedJob
{
    public function __construct(
        public string $uuid,
        public string $job,
        public string $queue,
        public ?string $organizationSlug,
        public CarbonImmutable $failedAt,
        public ?string $exception,
    ) {}
}
