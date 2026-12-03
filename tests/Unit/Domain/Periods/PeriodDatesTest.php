<?php

declare(strict_types=1);

use App\Domain\Periods\InvalidPeriodDates;
use App\Domain\Periods\PeriodDates;

it('accepts days in order, equal days included', function (string $start, string $end, string $close) {
    expect(PeriodDates::fromStrings($start, $end, $close)->toArray())
        ->toBe(['starts_on' => $start, 'ends_on' => $end, 'grades_close_on' => $close]);
})->with([
    'a normal term' => ['2027-01-01', '2027-06-30', '2027-07-15'],
    'one day, closing that day' => ['2027-01-01', '2027-01-01', '2027-01-01'],
]);

it('refuses an end before the start', function () {
    expect(fn () => PeriodDates::fromStrings('2027-02-01', '2027-01-31', '2027-03-01'))
        ->toThrow(InvalidPeriodDates::class, 'The end date cannot be before the start date.');
});

it('refuses grades closing before the end', function () {
    expect(fn () => PeriodDates::fromStrings('2027-01-01', '2027-06-30', '2027-06-29'))
        ->toThrow(InvalidPeriodDates::class, 'Grades cannot close before the period ends.');
});
