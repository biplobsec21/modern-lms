<?php

declare(strict_types=1);

namespace App\Actions\Periods;

use App\Domain\Periods\InvalidPeriodDates;
use App\Domain\Periods\PeriodDates;
use App\Domain\Periods\PeriodNameTaken;
use App\Models\AcademicPeriod;
use App\Models\Organization;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

/**
 * The rules shared by creating and editing a period (ORG-14): a squished
 * name, free in the organization ignoring case, and days in order.
 */
final class PeriodRecords
{
    /**
     * The attributes to store, after the checks.
     *
     * @return array{name: string, starts_on: string, ends_on: string, grades_close_on: string}
     *
     * @throws InvalidPeriodDates
     * @throws PeriodNameTaken
     */
    public function attributes(Organization $organization, PeriodData $data, ?AcademicPeriod $current = null): array
    {
        $name = Str::squish($data->name);
        $dates = PeriodDates::fromStrings($data->startsOn, $data->endsOn, $data->gradesCloseOn);

        $taken = AcademicPeriod::query()
            ->where('organization_id', $organization->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->when($current !== null, fn ($query) => $query->whereKeyNot($current?->id))
            ->exists();

        if ($taken) {
            throw PeriodNameTaken::inOrganization();
        }

        return ['name' => $name, ...$dates->toArray()];
    }

    /**
     * The audited values of a period, dates as calendar days.
     *
     * @return array{name: string, starts_on: string, ends_on: string, grades_close_on: string}
     */
    public static function values(AcademicPeriod $period): array
    {
        return [
            'name' => $period->name,
            'starts_on' => $period->starts_on->format('Y-m-d'),
            'ends_on' => $period->ends_on->format('Y-m-d'),
            'grades_close_on' => $period->grades_close_on->format('Y-m-d'),
        ];
    }

    /**
     * Turn a lost race on the unique name index into the up-front error.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     *
     * @throws PeriodNameTaken
     */
    public static function translatingNameRace(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (UniqueConstraintViolationException $exception) {
            if (str_contains($exception->getMessage(), 'academic_periods_organization_id_name_unique')) {
                throw PeriodNameTaken::inOrganization();
            }

            throw $exception;
        }
    }
}
