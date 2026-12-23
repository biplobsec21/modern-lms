<?php

namespace App\Models;

use App\Concerns\Immutable;
use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An image file that a version's lesson bodies use (CRS-09, RES-07). While
 * this row exists the file is kept and may be shown with the version.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $course_version_id
 * @property int $media_file_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read CourseVersion $version
 * @property-read MediaFile $file
 */
#[Fillable(['organization_id', 'course_version_id', 'media_file_id'])]
class CourseVersionImage extends Model
{
    use BelongsToOrganization, Immutable;

    /**
     * @return BelongsTo<CourseVersion, $this>
     */
    public function version(): BelongsTo
    {
        return $this->belongsTo(CourseVersion::class, 'course_version_id');
    }

    /**
     * @return BelongsTo<MediaFile, $this>
     */
    public function file(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'media_file_id');
    }
}
