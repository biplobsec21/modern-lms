<?php

namespace App\Models;

use App\Enums\Feature;
use App\Support\Tenancy\BelongsToOrganization;
use Database\Factories\OrganizationFeatureFlagFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One organization's own choice for an optional module (ORG-11). Read it
 * through App\Support\Features\Features, which skips rows of removed keys.
 *
 * @property int $id
 * @property int $organization_id
 * @property Feature $feature
 * @property bool $enabled
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['organization_id', 'feature', 'enabled'])]
class OrganizationFeatureFlag extends Model
{
    /** @use HasFactory<OrganizationFeatureFlagFactory> */
    use BelongsToOrganization, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'feature' => Feature::class,
            'enabled' => 'boolean',
        ];
    }
}
