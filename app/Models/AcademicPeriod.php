<?php

namespace App\Models;

use App\Concerns\HasPublicId;
use App\Support\Tenancy\BelongsToOrganization;
use Database\Factories\AcademicPeriodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * An academic or training period of one organization (ORG-03, ORG-14).
 * Its dates are calendar days in the organization's time zone.
 *
 * @property int $id
 * @property string $public_id
 * @property int $organization_id
 * @property string $name
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property Carbon $grades_close_on
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['organization_id', 'name', 'starts_on', 'ends_on', 'grades_close_on'])]
class AcademicPeriod extends Model
{
    /** @use HasFactory<AcademicPeriodFactory> */
    use BelongsToOrganization, HasFactory, HasPublicId;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'grades_close_on' => 'date',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}
