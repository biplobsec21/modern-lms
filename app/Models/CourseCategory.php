<?php

namespace App\Models;

use App\Concerns\HasPublicId;
use App\Support\Tenancy\BelongsToOrganization;
use Database\Factories\CourseCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A category of one organization's courses (CRS-02): a flat list, one
 * category per course at most.
 *
 * @property int $id
 * @property string $public_id
 * @property int $organization_id
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['organization_id', 'name'])]
class CourseCategory extends Model
{
    /** @use HasFactory<CourseCategoryFactory> */
    use BelongsToOrganization, HasFactory, HasPublicId;

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return HasMany<Course, $this>
     */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'course_category_id');
    }
}
