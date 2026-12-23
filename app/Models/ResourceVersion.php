<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToOrganization;
use Database\Factories\ResourceVersionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One file, address or edition a resource has had (RES-05). Its number,
 * file and address are written once and never change, so a later record
 * can refer to a version and always find what it referred to. Only the
 * label, the publication date and the ISBN or catalog number of the current
 * version can be corrected, by UpdateResource.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $resource_id
 * @property int $number
 * @property string|null $label
 * @property Carbon|null $published_on
 * @property string|null $identifier
 * @property int|null $media_file_id
 * @property string|null $file_name
 * @property string|null $file_extension
 * @property int|null $file_size
 * @property string|null $url
 * @property string|null $note
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read LibraryResource $resource
 * @property-read MediaFile|null $file
 * @property-read User|null $creator
 */
#[Fillable([
    'organization_id', 'resource_id', 'number', 'label', 'published_on', 'identifier', 'media_file_id',
    'file_name', 'file_extension', 'file_size', 'url', 'note', 'created_by',
])]
class ResourceVersion extends Model
{
    /** @use HasFactory<ResourceVersionFactory> */
    use BelongsToOrganization, HasFactory;

    /**
     * @return BelongsTo<LibraryResource, $this>
     */
    public function resource(): BelongsTo
    {
        return $this->belongsTo(LibraryResource::class, 'resource_id');
    }

    /**
     * @return BelongsTo<MediaFile, $this>
     */
    public function file(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'media_file_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'published_on' => 'date',
            'file_size' => 'integer',
        ];
    }
}
