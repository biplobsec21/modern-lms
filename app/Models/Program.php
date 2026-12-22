<?php

namespace App\Models;

use App\Concerns\HasPublicId;
use App\Enums\ProgramSequencing;
use App\Enums\ProgramStatus;
use App\Support\Tenancy\BelongsToOrganization;
use Database\Factories\ProgramFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A program of one organization (CRS-03): an ordered set of its courses,
 * with outcomes and stored rules for how it is taken and completed.
 *
 * @property int $id
 * @property string $public_id
 * @property int $organization_id
 * @property string $title
 * @property string $code
 * @property string|null $description
 * @property ProgramStatus $status
 * @property ProgramSequencing $sequencing
 * @property int $electives_required
 * @property int $owner_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $owner
 * @property-read Collection<int, ProgramOutcome> $outcomes
 * @property-read Collection<int, ProgramCourse> $courseLinks
 */
#[Fillable(['organization_id', 'title', 'code', 'description', 'status', 'sequencing', 'electives_required', 'owner_id'])]
class Program extends Model
{
    /** @use HasFactory<ProgramFactory> */
    use BelongsToOrganization, HasFactory, HasPublicId;

    protected $attributes = [
        'status' => 'draft',
        'sequencing' => 'any_order',
        'electives_required' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProgramStatus::class,
            'sequencing' => ProgramSequencing::class,
            'electives_required' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return HasMany<ProgramOutcome, $this>
     */
    public function outcomes(): HasMany
    {
        return $this->hasMany(ProgramOutcome::class)->orderBy('position')->orderBy('id');
    }

    /**
     * The program's courses in their set order, each with its course.
     *
     * @return HasMany<ProgramCourse, $this>
     */
    public function courseLinks(): HasMany
    {
        return $this->hasMany(ProgramCourse::class)->orderBy('position')->orderBy('id');
    }
}
