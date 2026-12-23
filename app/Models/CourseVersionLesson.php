<?php

namespace App\Models;

use App\Concerns\HasPublicId;
use App\Concerns\Immutable;
use App\Enums\LessonType;
use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A lesson as it was in one version of a course (CRS-09). `lesson_key` is
 * the same in every version that holds the same lesson, so a learner's
 * place can later be carried from one version to the next.
 *
 * @property int $id
 * @property string $public_id
 * @property int $organization_id
 * @property int $course_version_id
 * @property int $course_version_module_id
 * @property string $lesson_key
 * @property int $position
 * @property string $title
 * @property LessonType $type
 * @property int|null $estimated_minutes
 * @property list<string>|null $objectives
 * @property array<string, mixed>|null $body a rich-text document, as cleaned at publication
 * @property string|null $instructor_guidance
 * @property string|null $url
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read CourseVersion $version
 * @property-read CourseVersionModule $module
 */
#[Fillable([
    'organization_id', 'course_version_id', 'course_version_module_id', 'lesson_key', 'position', 'title', 'type',
    'estimated_minutes', 'objectives', 'body', 'instructor_guidance', 'url',
])]
class CourseVersionLesson extends Model
{
    use BelongsToOrganization, HasPublicId, Immutable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => LessonType::class,
            'position' => 'integer',
            'estimated_minutes' => 'integer',
            'objectives' => 'array',
            'body' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return BelongsTo<CourseVersion, $this>
     */
    public function version(): BelongsTo
    {
        return $this->belongsTo(CourseVersion::class, 'course_version_id');
    }

    /**
     * @return BelongsTo<CourseVersionModule, $this>
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseVersionModule::class, 'course_version_module_id');
    }
}
