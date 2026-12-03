<?php

namespace Database\Factories\Concerns;

use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Eloquent\Model;

/**
 * Factories for organization-owned models write rows for whichever
 * organization the test names, so they create through the approved
 * cross-organization path. Application code never does this.
 */
trait CreatesAcrossOrganizations
{
    /**
     * @param  (callable(array<string, mixed>): array<string, mixed>)|array<string, mixed>  $attributes
     */
    public function create($attributes = [], ?Model $parent = null)
    {
        return Tenancy::acrossOrganizations(fn () => parent::create($attributes, $parent));
    }
}
