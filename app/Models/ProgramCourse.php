<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * A course in a program (CRS-03): its place in the order and whether it is
 * required or elective. A link row of its own organization.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $program_id
 * @property int $course_id
 * @property int $position
 * @property bool $required
 * @property-read Course $course
 * @property-read Program $program
 */
#[Fillable(['organization_id', 'program_id', 'course_id', 'position', 'required'])]
class ProgramCourse extends Pivot
{
    use BelongsToOrganization;

    /**
     * @var string
     */
    protected $table = 'program_courses';

    /**
     * @var bool
     */
    public $incrementing = true;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'required' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }
}
