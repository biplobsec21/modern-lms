<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * A tag on a course. A link row of its own organization.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $course_id
 * @property int $tag_id
 */
#[Fillable(['organization_id', 'course_id', 'tag_id'])]
class CourseTag extends Pivot
{
    use BelongsToOrganization;

    /**
     * @var string
     */
    protected $table = 'course_tags';

    /**
     * @var bool
     */
    public $incrementing = true;
}
