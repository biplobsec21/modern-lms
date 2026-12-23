<?php

namespace Database\Factories;

use App\Domain\Files\FilePurpose;
use App\Models\Lesson;
use App\Models\LessonImage;
use App\Models\MediaFile;
use Database\Factories\Concerns\CreatesAcrossOrganizations;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A lesson using a clean image file of its own organization.
 *
 * @extends Factory<LessonImage>
 */
class LessonImageFactory extends Factory
{
    use CreatesAcrossOrganizations;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lesson_id' => Lesson::factory(),
            'organization_id' => fn (array $attributes): int => (int) Lesson::query()->whereKey($attributes['lesson_id'])->value('organization_id'),
            'media_file_id' => fn (array $attributes) => MediaFile::factory()->attached()->state([
                'organization_id' => $attributes['organization_id'],
                'purpose' => FilePurpose::LessonImage,
            ]),
        ];
    }
}
