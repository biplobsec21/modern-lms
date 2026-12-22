<?php

namespace App\Models;

use App\Concerns\HasPublicId;
use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One outcome statement of a course (CRS-02). It keeps its identity when it
 * is reworded or moved, so later records can point at it.
 *
 * @property int $id
 * @property string $public_id
 * @property int $organization_id
 * @property int $course_id
 * @property int $position
 * @property string $statement
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['organization_id', 'course_id', 'position', 'statement'])]
class CourseOutcome extends Model
{
    use BelongsToOrganization, HasPublicId;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }
}
