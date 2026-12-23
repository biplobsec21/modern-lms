<?php

namespace App\Models;

use App\Concerns\HasPublicId;
use App\Enums\ResourceAvailability;
use App\Enums\ResourceKind;
use App\Enums\ResourceType;
use App\Enums\ScanState;
use App\Support\Tenancy\BelongsToOrganization;
use Database\Factories\LibraryResourceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An entry in an organization's resource library, kept in `resources`
 * (RES-01, RES-02). The class is not called Resource because that is also
 * the name of a PHP type, which tools rewrite in doc comments. It is a file,
 * a link or a catalog reference, with the details that describe it whatever
 * its version. What it points at lives in its versions (RES-05).
 *
 * The kind, the current version, who added it, the archive time and the
 * change counter are set only by the Actions in app/Actions/Resources, so
 * they are not mass assignable.
 *
 * @property int $id
 * @property string $public_id
 * @property int $organization_id
 * @property ResourceKind $kind
 * @property ResourceType $type
 * @property string $title
 * @property string|null $author
 * @property string|null $description
 * @property string|null $language
 * @property string|null $audience
 * @property string|null $rights_note
 * @property int|null $current_version_id
 * @property int|null $added_by
 * @property Carbon|null $archived_at
 * @property int $lock_version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ResourceVersion|null $currentVersion
 * @property-read Collection<int, ResourceVersion> $versions
 * @property-read Collection<int, Tag> $tags
 * @property-read User|null $adder
 */
#[Fillable(['organization_id', 'title', 'author', 'description', 'language', 'audience', 'rights_note'])]
class LibraryResource extends Model
{
    /** @use HasFactory<LibraryResourceFactory> */
    use BelongsToOrganization, HasFactory, HasPublicId;

    /**
     * @var string
     */
    protected $table = 'resources';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'lock_version' => 1,
    ];

    /**
     * @return BelongsTo<ResourceVersion, $this>
     */
    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(ResourceVersion::class, 'current_version_id');
    }

    /**
     * Newest first.
     *
     * @return HasMany<ResourceVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(ResourceVersion::class, 'resource_id')->orderByDesc('number');
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'resource_tags', 'resource_id', 'tag_id')->orderBy('tags.name');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function adder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    /**
     * Resources with the given availability (RES-04). With none, everything
     * that is not archived.
     *
     * @param  Builder<LibraryResource>  $query
     */
    public function scopeAvailability(Builder $query, ?ResourceAvailability $availability): void
    {
        if ($availability === ResourceAvailability::Archived) {
            $query->whereNotNull('archived_at');

            return;
        }

        $query->whereNull('archived_at');

        $refused = [ScanState::Infected, ScanState::Rejected];

        match ($availability) {
            null => null,
            ResourceAvailability::Checking => $query->whereHas('currentVersion.file', fn (Builder $query) => $query->where('scan_state', ScanState::Pending)),
            ResourceAvailability::Refused => $query->whereHas('currentVersion.file', fn (Builder $query) => $query->whereIn('scan_state', $refused)),
            // A clean file, or no file at all (a link, a catalog reference).
            ResourceAvailability::Available => $query->whereDoesntHave('currentVersion.file', fn (Builder $query) => $query->where('scan_state', '!=', ScanState::Clean)),
        };
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ResourceKind::class,
            'type' => ResourceType::class,
            'archived_at' => 'datetime',
            'lock_version' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}
