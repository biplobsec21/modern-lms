<?php

namespace App\Models;

use App\Concerns\HasPublicId;
use App\Enums\CourseStatus;
use App\Support\Tenancy\BelongsToOrganization;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A course of one organization (CRS-01, CRS-02): its descriptive details,
 * owner, instructors, outcomes, tags and prerequisites. Content, versions
 * and publishing come with later sub-tasks.
 *
 * @property int $id
 * @property string $public_id
 * @property int $organization_id
 * @property string $title
 * @property string $code
 * @property string|null $description
 * @property string|null $level
 * @property string $language
 * @property int|null $duration_minutes
 * @property CourseStatus $status
 * @property int|null $course_category_id
 * @property int $owner_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read CourseCategory|null $category
 * @property-read User $owner
 * @property-read Collection<int, CourseOutcome> $outcomes
 * @property-read Collection<int, Tag> $tags
 * @property-read Collection<int, Course> $prerequisites
 * @property-read Collection<int, Course> $requiredBy
 * @property-read Collection<int, User> $instructors
 * @property-read Collection<int, Program> $programs
 * @property-read Collection<int, CourseModule> $modules
 * @property-read Collection<int, Lesson> $lessons
 */
#[Fillable(['organization_id', 'title', 'code', 'description', 'level', 'language', 'duration_minutes', 'status', 'course_category_id', 'owner_id'])]
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use BelongsToOrganization, HasFactory, HasPublicId;

    protected $attributes = [
        'status' => 'draft',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CourseStatus::class,
            'duration_minutes' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return BelongsTo<CourseCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CourseCategory::class, 'course_category_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return HasMany<CourseOutcome, $this>
     */
    public function outcomes(): HasMany
    {
        return $this->hasMany(CourseOutcome::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'course_tags')->orderBy('tags.name');
    }

    /**
     * The courses this one names as prerequisites.
     *
     * @return BelongsToMany<Course, $this>
     */
    public function prerequisites(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'course_prerequisites', 'course_id', 'prerequisite_id')->orderBy('courses.code');
    }

    /**
     * The courses that name this one as a prerequisite.
     *
     * @return BelongsToMany<Course, $this>
     */
    public function requiredBy(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'course_prerequisites', 'prerequisite_id', 'course_id')->orderBy('courses.code');
    }

    /**
     * Everyone named as an instructor, whether or not they are still an
     * active member; pages show active members only.
     *
     * @return BelongsToMany<User, $this>
     */
    public function instructors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_instructors')->orderBy('users.name');
    }

    /**
     * The course's modules in their set order (CRS-04).
     *
     * @return HasMany<CourseModule, $this>
     */
    public function modules(): HasMany
    {
        return $this->hasMany(CourseModule::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Every lesson of the course, whatever its module.
     *
     * @return HasMany<Lesson, $this>
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }

    /**
     * @return BelongsToMany<Program, $this>
     */
    public function programs(): BelongsToMany
    {
        return $this->belongsToMany(Program::class, 'program_courses')->orderBy('programs.code');
    }
}
