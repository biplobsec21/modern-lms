<?php

namespace Database\Factories;

use App\Enums\LessonType;
use App\Models\CourseModule;
use App\Models\Lesson;
use Database\Factories\Concerns\CreatesAcrossOrganizations;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Give it a module; the course and the organization follow from the module.
 * The lookups run inside the factory's cross-organization create.
 *
 * @extends Factory<Lesson>
 */
class LessonFactory extends Factory
{
    use CreatesAcrossOrganizations;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_module_id' => CourseModule::factory(),
            'course_id' => fn (array $attributes): int => (int) CourseModule::query()->whereKey($attributes['course_module_id'])->value('course_id'),
            'organization_id' => fn (array $attributes): int => (int) CourseModule::query()->whereKey($attributes['course_module_id'])->value('organization_id'),
            'position' => 1,
            'title' => 'Lesson '.fake()->unique()->numerify('####'),
            'type' => LessonType::Text,
            'estimated_minutes' => null,
            'objectives' => null,
            'body' => null,
            'instructor_guidance' => null,
            'url' => null,
        ];
    }
}
