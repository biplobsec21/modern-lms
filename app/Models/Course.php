<?php

namespace App\Models;

use App\Concerns\HasPublicId;
use App\Domain\Courses\CourseLifecycle;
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
 * owner, instructors, outcomes, tags and prerequisites. These rows are the
 * working copy; each publication copies it into a CourseVersion (CRS-09).
 * Status, review and the latest version are set only by the Actions in
 * app/Actions/CourseLifecycle, so they are not mass assignable.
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
 * @property int|null $latest_version_id
 * @property int|null $review_requested_by
 * @property Carbon|null $review_requested_at
 * @property string|null $review_note
 * @property int $lock_version the change counter of the course's details; see App\Support\Editing\EditLock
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
 * @property-read CourseVersion|null $latestVersion
 * @property-read Collection<int, CourseVersion> $versions
 * @property-read Collection<int, CourseEvent> $events
 * @property-read User|null $reviewRequester
 */
#[Fillable(['organization_id', 'title', 'code', 'description', 'level', 'language', 'duration_minutes', 'status', 'course_category_id', 'owner_id'])]
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use BelongsToOrganization, HasFactory, HasPublicId;

    protected $attributes = [
        'status' => 'draft',
        'lock_version' => 1,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CourseStatus::class,
            'duration_minutes' => 'integer',
            'review_requested_at' => 'datetime',
            'lock_version' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * Where the course stands, for asking which moves it allows (CRS-08).
     */
    public function lifecycle(): CourseLifecycle
    {
        return new CourseLifecycle($this->status, $this->review_requested_at !== null, $this->latest_version_id !== null);
    }

    /**
     * @return BelongsTo<CourseVersion, $this>
     */
    public function latestVersion(): BelongsTo
    {
        return $this->belongsTo(CourseVersion::class, 'latest_version_id');
    }

    /**
     * @return HasMany<CourseVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(CourseVersion::class)->orderByDesc('number');
    }

    /**
     * @return HasMany<CourseEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(CourseEvent::class)->orderByDesc('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewRequester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'review_requested_by');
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
