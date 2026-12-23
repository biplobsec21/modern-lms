<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\CourseModule;
use Database\Factories\Concerns\CreatesAcrossOrganizations;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Give it a course; the organization follows from the course. The lookup
 * runs inside the factory's cross-organization create.
 *
 * @extends Factory<CourseModule>
 */
class CourseModuleFactory extends Factory
{
    use CreatesAcrossOrganizations;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'organization_id' => fn (array $attributes): int => (int) Course::query()->whereKey($attributes['course_id'])->value('organization_id'),
            'position' => 1,
            'title' => 'Module '.fake()->unique()->numerify('####'),
            'summary' => null,
        ];
    }
}
