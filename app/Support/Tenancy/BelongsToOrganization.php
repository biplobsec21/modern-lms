<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * For every model whose table carries organization_id (TEN-03):
 *
 *  - queries are confined to the current organization and fail closed;
 *  - organization_id is filled from the current organization on create;
 *  - writing or deleting a row of another organization is refused.
 *
 * @property int $organization_id
 * @property-read Organization $organization
 */
trait BelongsToOrganization
{
    public static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope(new OrganizationScope);

        static::creating(function (Model $model): void {
            $current = app(CurrentOrganization::class);

            if ($model->getAttribute('organization_id') === null) {
                $model->setAttribute('organization_id', $current->id());

                return;
            }

            $current->assertMayWrite((int) $model->getAttribute('organization_id'));
        });

        static::updating(function (Model $model): void {
            $current = app(CurrentOrganization::class);

            $current->assertMayWrite((int) $model->getOriginal('organization_id'));

            if ($model->isDirty('organization_id')) {
                throw OrganizationMismatch::onWrite();
            }
        });

        static::deleting(function (Model $model): void {
            app(CurrentOrganization::class)->assertMayWrite((int) $model->getOriginal('organization_id'));
        });
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
