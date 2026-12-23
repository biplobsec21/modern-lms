<?php

namespace App\Models;

use App\Concerns\HasPublicId;
use App\Enums\LessonType;
use App\Support\Tenancy\BelongsToOrganization;
use Database\Factories\LessonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A lesson in a module of a course (CRS-04 to CRS-06). Its module always
 * belongs to its course: the database refuses anything else.
 *
 * @property int $id
 * @property string $public_id
 * @property int $organization_id
 * @property int $course_id
 * @property int $course_module_id
 * @property int $position
 * @property string $title
 * @property LessonType $type
 * @property int|null $estimated_minutes
 * @property list<string>|null $objectives
 * @property array<string, mixed>|null $body a rich-text document, as cleaned on saving
 * @property string|null $instructor_guidance
 * @property string|null $url
 * @property int $lock_version the change counter, which is also the number of the newest revision
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Course $course
 * @property-read CourseModule $module
 */
#[Fillable(['organization_id', 'course_id', 'course_module_id', 'position', 'title', 'type', 'estimated_minutes', 'objectives', 'body', 'instructor_guidance', 'url'])]
class Lesson extends Model
{
    /** @use HasFactory<LessonFactory> */
    use BelongsToOrganization, HasFactory, HasPublicId;

    /** @var array<string, int> a new record starts at change 1 */
    protected $attributes = [
        'lock_version' => 1,
    ];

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
            'lock_version' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * The saved states of the lesson, newest first (CRS-15).
     *
     * @return HasMany<LessonRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(LessonRevision::class)->orderByDesc('number');
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo<CourseModule, $this>
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }
}
