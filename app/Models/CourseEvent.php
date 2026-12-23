<?php

namespace App\Models;

use App\Concerns\Immutable;
use App\Enums\CourseEventType;
use App\Enums\CourseStatus;
use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One entry in the history of a course (CRS-15): a lifecycle move, with
 * who made it, when, with which note, and the version a publication made;
 * or a change to the course's details, with which parts changed. The course page's
 * history reads these; the audit log holds its own entry for each step.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $course_id
 * @property CourseEventType $type
 * @property list<string>|null $changed which parts of the details changed, for a details change
 * @property int $actor_id
 * @property string|null $note
 * @property CourseStatus $from_status
 * @property CourseStatus $to_status
 * @property int|null $course_version_id
 * @property Carbon $created_at
 * @property-read User $actor
 * @property-read CourseVersion|null $version
 */
#[Fillable(['organization_id', 'course_id', 'type', 'actor_id', 'note', 'changed', 'from_status', 'to_status', 'course_version_id', 'created_at'])]
class CourseEvent extends Model
{
    use BelongsToOrganization, Immutable;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CourseEventType::class,
            'changed' => 'array',
            'from_status' => CourseStatus::class,
            'to_status' => CourseStatus::class,
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return BelongsTo<CourseVersion, $this>
     */
    public function version(): BelongsTo
    {
        return $this->belongsTo(CourseVersion::class, 'course_version_id');
    }
}
