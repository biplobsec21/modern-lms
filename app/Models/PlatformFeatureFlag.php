<?php

namespace App\Models;

use App\Enums\Feature;
use Database\Factories\PlatformFeatureFlagFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The platform's default and lock for one optional module (ORG-11).
 * Platform-wide: it belongs to no organization. Read it through
 * App\Support\Features\Features, which skips rows of removed keys.
 *
 * @property int $id
 * @property Feature $feature
 * @property bool $enabled
 * @property bool $locked
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['feature', 'enabled', 'locked'])]
class PlatformFeatureFlag extends Model
{
    /** @use HasFactory<PlatformFeatureFlagFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'feature' => Feature::class,
            'enabled' => 'boolean',
            'locked' => 'boolean',
        ];
    }
}
