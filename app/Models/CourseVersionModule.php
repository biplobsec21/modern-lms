<?php

namespace App\Models;

use App\Concerns\Immutable;
use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A module as it was in one version of a course (CRS-09). `module_key` is
 * the same in every version that holds the same module.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $course_version_id
 * @property string $module_key
 * @property int $position
 * @property string $title
 * @property string|null $summary
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, CourseVersionLesson> $lessons
 */
#[Fillable(['organization_id', 'course_version_id', 'module_key', 'position', 'title', 'summary'])]
class CourseVersionModule extends Model
{
    use BelongsToOrganization, Immutable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    /**
     * @return HasMany<CourseVersionLesson, $this>
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(CourseVersionLesson::class)->orderBy('position');
    }
}
