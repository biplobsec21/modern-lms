<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * A person named as an instructor of a course (CRS-02). A link row of its own organization.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $course_id
 * @property int $user_id
 */
#[Fillable(['organization_id', 'course_id', 'user_id'])]
class CourseInstructor extends Pivot
{
    use BelongsToOrganization;

    /**
     * @var string
     */
    protected $table = 'course_instructors';

    /**
     * @var bool
     */
    public $incrementing = true;
}
