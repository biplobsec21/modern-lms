<?php

declare(strict_types=1);

namespace App\Domain\Periods;

use Carbon\CarbonImmutable;

/**
 * The order of a period's calendar days (ORG-14): it ends on or after it
 * starts, and its grades close on or after it ends. Periods may overlap.
 */
final readonly class PeriodDates
{
    /**
     * @throws InvalidPeriodDates
     */
    public function __construct(
        public CarbonImmutable $startsOn,
        public CarbonImmutable $endsOn,
        public CarbonImmutable $gradesCloseOn,
    ) {
        if ($endsOn->lt($startsOn)) {
            throw InvalidPeriodDates::endsBeforeStart();
        }

        if ($gradesCloseOn->lt($endsOn)) {
            throw InvalidPeriodDates::gradesCloseBeforeEnd();
        }
    }

    /**
     * Parse "Y-m-d" calendar days.
     *
     * @throws InvalidPeriodDates
     */
    public static function fromStrings(string $startsOn, string $endsOn, string $gradesCloseOn): self
    {
        $day = fn (string $value): CarbonImmutable => CarbonImmutable::createFromFormat('!Y-m-d', $value, 'UTC')
            ?: throw new \InvalidArgumentException("Not a calendar day: {$value}");

        return new self($day($startsOn), $day($endsOn), $day($gradesCloseOn));
    }

    /**
     * @return array{starts_on: string, ends_on: string, grades_close_on: string}
     */
    public function toArray(): array
    {
        return [
            'starts_on' => $this->startsOn->format('Y-m-d'),
            'ends_on' => $this->endsOn->format('Y-m-d'),
            'grades_close_on' => $this->gradesCloseOn->format('Y-m-d'),
        ];
    }
}
