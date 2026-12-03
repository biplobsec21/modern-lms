<?php

declare(strict_types=1);

namespace App\Actions\Periods;

/**
 * A period's name and calendar days ("Y-m-d") as submitted.
 */
final readonly class PeriodData
{
    public function __construct(
        public string $name,
        public string $startsOn,
        public string $endsOn,
        public string $gradesCloseOn,
    ) {}
}
