<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * One course named as a prerequisite of another (CRS-02). A link row of its own organization.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $course_id
 * @property int $prerequisite_id
 */
#[Fillable(['organization_id', 'course_id', 'prerequisite_id'])]
class CoursePrerequisite extends Pivot
{
    use BelongsToOrganization;

    /**
     * @var string
     */
    protected $table = 'course_prerequisites';

    /**
     * @var bool
     */
    public $incrementing = true;
}
