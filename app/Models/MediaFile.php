<?php

namespace App\Models;

use App\Concerns\HasPublicId;
use App\Domain\Files\FilePurpose;
use App\Enums\ScanState;
use App\Support\Tenancy\BelongsToOrganization;
use Database\Factories\MediaFileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * A stored file of one organization: the record, kept apart from its bytes
 * (RES-08). The bytes are private and reachable only through the signed
 * download route once the file is clean (RES-07, RES-09, SEC-08).
 *
 * @property int $id
 * @property string $public_id
 * @property int $organization_id
 * @property int|null $uploaded_by
 * @property FilePurpose $purpose
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string $extension
 * @property string $mime_type
 * @property int $size
 * @property string $checksum
 * @property ScanState $scan_state
 * @property string|null $scan_detail
 * @property Carbon|null $checked_at
 * @property Carbon|null $attached_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $uploader
 */
#[Fillable([
    'organization_id', 'uploaded_by', 'purpose', 'disk', 'path', 'original_name', 'extension',
    'mime_type', 'size', 'checksum', 'scan_state', 'scan_detail', 'checked_at', 'attached_at',
])]
class MediaFile extends Model
{
    /** @use HasFactory<MediaFileFactory> */
    use BelongsToOrganization, HasFactory, HasPublicId;

    protected $attributes = [
        'scan_state' => 'pending',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * @param  Builder<MediaFile>  $query
     */
    public function scopeClean(Builder $query): void
    {
        $query->where('scan_state', ScanState::Clean);
    }

    public function hasPassedCheck(): bool
    {
        return $this->scan_state === ScanState::Clean;
    }

    /**
     * The only release check: clean, and the bytes are still there.
     */
    public function isDownloadable(): bool
    {
        return $this->hasPassedCheck() && Storage::disk($this->disk)->exists($this->path);
    }

    public function deleteBytes(): void
    {
        Storage::disk($this->disk)->delete($this->path);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purpose' => FilePurpose::class,
            'scan_state' => ScanState::class,
            'size' => 'integer',
            'checked_at' => 'datetime',
            'attached_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}
