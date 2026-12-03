<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Confines every query on a tenant model to the current organization. With no
 * organization selected the query throws instead of running unfiltered
 * (TEN-04). Removing it is allowed only in the classes listed in the
 * architecture tests (TEN-05).
 *
 * @template TModel of Model
 *
 * @implements Scope<TModel>
 */
final class OrganizationScope implements Scope
{
    /**
     * @param  Builder<covariant TModel>  $builder
     * @param  TModel  $model
     */
    public function apply(Builder $builder, Model $model): void
    {
        $current = app(CurrentOrganization::class);

        if ($current->isCrossOrganization()) {
            return;
        }

        $builder->where($model->qualifyColumn('organization_id'), $current->id());
    }
}
