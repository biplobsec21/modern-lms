<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An image file that a lesson revision's body names (CRS-15, RES-07). While
 * this row exists the file is kept, so a restored revision has its
 * pictures.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $lesson_revision_id
 * @property int $media_file_id
 * @property Carbon $created_at
 * @property-read LessonRevision $revision
 */
#[Fillable(['organization_id', 'lesson_revision_id', 'media_file_id', 'created_at'])]
class LessonRevisionImage extends Model
{
    use BelongsToOrganization;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<LessonRevision, $this>
     */
    public function revision(): BelongsTo
    {
        return $this->belongsTo(LessonRevision::class, 'lesson_revision_id');
    }
}
