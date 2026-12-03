<?php

namespace Database\Factories;

use App\Models\AcademicPeriod;
use App\Models\Organization;
use Database\Factories\Concerns\CreatesAcrossOrganizations;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicPeriod>
 */
class AcademicPeriodFactory extends Factory
{
    use CreatesAcrossOrganizations;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('2027-01-01', '2027-06-30');

        return [
            'organization_id' => Organization::factory(),
            'name' => fake()->unique()->numerify('Intake ###'),
            'starts_on' => $start->format('Y-m-d'),
            'ends_on' => (clone $start)->modify('+5 months')->format('Y-m-d'),
            'grades_close_on' => (clone $start)->modify('+6 months')->format('Y-m-d'),
        ];
    }
}
