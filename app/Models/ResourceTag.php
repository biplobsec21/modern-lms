<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * A tag on a library resource (RES-02). A link row of its own organization.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $resource_id
 * @property int $tag_id
 */
#[Fillable(['organization_id', 'resource_id', 'tag_id'])]
class ResourceTag extends Pivot
{
    use BelongsToOrganization;

    /**
     * @var string
     */
    protected $table = 'resource_tags';

    /**
     * @var bool
     */
    public $incrementing = true;
}
