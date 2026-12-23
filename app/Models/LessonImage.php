<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToOrganization;
use Database\Factories\LessonImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One use of an image file by a lesson's body (CRS-06). The body names the
 * file; this row is what the download rule and the file cleanup read.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $lesson_id
 * @property int $media_file_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Lesson $lesson
 * @property-read MediaFile $file
 */
#[Fillable(['organization_id', 'lesson_id', 'media_file_id'])]
class LessonImage extends Model
{
    /** @use HasFactory<LessonImageFactory> */
    use BelongsToOrganization, HasFactory;

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * @return BelongsTo<MediaFile, $this>
     */
    public function file(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'media_file_id');
    }
}
