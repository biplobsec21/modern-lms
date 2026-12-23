<?php

namespace App\Models;

use App\Concerns\HasPublicId;
use App\Concerns\Immutable;
use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One publication of a course (CRS-09): a numbered copy of its details,
 * with its outline in the version's own modules and lessons. Written once
 * by App\Support\Courses\CourseVersions and never changed.
 *
 * @property int $id
 * @property string $public_id
 * @property int $organization_id
 * @property int $course_id
 * @property int $number
 * @property int $published_by
 * @property Carbon $published_at
 * @property string|null $note
 * @property string $title
 * @property string $code
 * @property string|null $description
 * @property string|null $level
 * @property string $language
 * @property int|null $duration_minutes
 * @property string|null $category_name
 * @property list<string> $outcomes
 * @property string $content_hash
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Course $course
 * @property-read User $publisher
 * @property-read Collection<int, CourseVersionModule> $modules
 * @property-read Collection<int, CourseVersionLesson> $lessons
 */
#[Fillable([
    'organization_id', 'course_id', 'number', 'published_by', 'published_at', 'note', 'title', 'code',
    'description', 'level', 'language', 'duration_minutes', 'category_name', 'outcomes', 'content_hash',
])]
class CourseVersion extends Model
{
    use BelongsToOrganization, HasPublicId, Immutable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'published_at' => 'datetime',
            'duration_minutes' => 'integer',
            'outcomes' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /**
     * @return HasMany<CourseVersionModule, $this>
     */
    public function modules(): HasMany
    {
        return $this->hasMany(CourseVersionModule::class)->orderBy('position');
    }

    /**
     * @return HasMany<CourseVersionLesson, $this>
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(CourseVersionLesson::class);
    }
}
