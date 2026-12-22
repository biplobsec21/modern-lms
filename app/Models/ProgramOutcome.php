<?php

namespace App\Models;

use App\Concerns\HasPublicId;
use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One outcome statement of a program (CRS-03).
 *
 * @property int $id
 * @property string $public_id
 * @property int $organization_id
 * @property int $program_id
 * @property int $position
 * @property string $statement
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['organization_id', 'program_id', 'position', 'statement'])]
class ProgramOutcome extends Model
{
    use BelongsToOrganization, HasPublicId;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }
}
