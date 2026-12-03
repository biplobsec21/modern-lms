<?php

declare(strict_types=1);

use App\Models\Organization;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
 * The database itself refuses a period whose days are out of order (ORG-14),
 * on MariaDB and MySQL alike.
 */

beforeEach(fn () => $this->artisan('migrate:fresh'));

function insertPeriod(array $days): void
{
    DB::table('academic_periods')->insert([
        'public_id' => (string) Str::ulid(),
        'organization_id' => Organization::factory()->create()->id,
        'name' => 'Intake '.Str::random(4),
        ...$days,
    ]);
}

it('accepts a period whose days are in order, equal days included', function () {
    insertPeriod(['starts_on' => '2027-01-01', 'ends_on' => '2027-01-01', 'grades_close_on' => '2027-01-01']);

    expect(DB::table('academic_periods')->count())->toBe(1);
});

it('refuses a period that ends before it starts or closes grades before it ends', function (array $days) {
    expect(fn () => insertPeriod($days))->toThrow(QueryException::class);
})->with([
    'ends before start' => [['starts_on' => '2027-02-01', 'ends_on' => '2027-01-31', 'grades_close_on' => '2027-03-01']],
    'grades close before end' => [['starts_on' => '2027-01-01', 'ends_on' => '2027-06-30', 'grades_close_on' => '2027-06-29']],
]);
