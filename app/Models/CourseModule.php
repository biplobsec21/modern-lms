<?php

namespace App\Models;

use App\Concerns\HasPublicId;
use App\Support\Tenancy\BelongsToOrganization;
use Database\Factories\CourseModuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A module of a course (CRS-04): an ordered group of lessons.
 *
 * @property int $id
 * @property string $public_id
 * @property int $organization_id
 * @property int $course_id
 * @property int $position
 * @property string $title
 * @property string|null $summary
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Course $course
 * @property-read Collection<int, Lesson> $lessons
 */
#[Fillable(['organization_id', 'course_id', 'position', 'title', 'summary'])]
class CourseModule extends Model
{
    /** @use HasFactory<CourseModuleFactory> */
    use BelongsToOrganization, HasFactory, HasPublicId;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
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
     * @return HasMany<Lesson, $this>
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('position')->orderBy('id');
    }
}
