<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Organization;
use App\Models\User;
use Database\Factories\Concerns\CreatesAcrossOrganizations;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    use CreatesAcrossOrganizations;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'title' => 'Course '.fake()->unique()->numerify('####'),
            'code' => strtoupper(fake()->unique()->bothify('???-###')),
            'description' => null,
            'level' => null,
            'language' => 'en',
            'duration_minutes' => null,
            'owner_id' => User::factory(),
        ];
    }
}
