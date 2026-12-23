<?php

namespace App\Models;

use App\Concerns\HasPublicId;
use App\Enums\LessonType;
use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A lesson as it was at one save (CRS-15). Its number is the lesson's
 * change counter at that save. Written by App\Support\Courses\
 * LessonRevisions; the oldest are removed when a lesson has more than it
 * keeps, and all go with their lesson.
 *
 * @property int $id
 * @property string $public_id
 * @property int $organization_id
 * @property int $lesson_id
 * @property int $number
 * @property int|null $saved_by
 * @property int|null $restored_from
 * @property string $title
 * @property LessonType $type
 * @property int|null $estimated_minutes
 * @property list<string>|null $objectives
 * @property array<string, mixed>|null $body a rich-text document, as cleaned when it was saved
 * @property string|null $instructor_guidance
 * @property string|null $url
 * @property Carbon $created_at
 * @property-read Lesson $lesson
 * @property-read User|null $author
 */
#[Fillable([
    'organization_id', 'lesson_id', 'number', 'saved_by', 'restored_from', 'title', 'type', 'estimated_minutes',
    'objectives', 'body', 'instructor_guidance', 'url', 'created_at',
])]
class LessonRevision extends Model
{
    use BelongsToOrganization, HasPublicId;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'restored_from' => 'integer',
            'type' => LessonType::class,
            'estimated_minutes' => 'integer',
            'objectives' => 'array',
            'body' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'saved_by');
    }
}
