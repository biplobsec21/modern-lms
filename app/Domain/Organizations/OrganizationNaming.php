<?php

declare(strict_types=1);

namespace App\Domain\Organizations;

use Illuminate\Support\Str;

/**
 * Business rules for naming a organization.
 *
 * A organization is addressed by a slug in the URL path, so a name is only acceptable
 * when a slug can be derived from it (a name such as "!!!" cannot be routed).
 */
class OrganizationNaming
{
    /**
     * Normalize a name the way it is stored.
     */
    public function normalize(string $name): string
    {
        return Str::squish($name);
    }

    /**
     * Derive the base URL slug for a name. Uniqueness is a persistence concern.
     */
    public function slugFor(string $name): string
    {
        return Str::slug($name);
    }

    /**
     * Determine whether a organization may carry the given name.
     */
    public function isAcceptable(string $name): bool
    {
        return $this->slugFor($name) !== '';
    }

    /**
     * @throws InvalidOrganizationName
     */
    public function assertAcceptable(string $name): void
    {
        if (! $this->isAcceptable($name)) {
            throw InvalidOrganizationName::hasNoUrlSlug();
        }
    }
}
