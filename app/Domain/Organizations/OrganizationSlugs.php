<?php

declare(strict_types=1);

namespace App\Domain\Organizations;

use App\Models\Organization;
use App\Support\Tenancy\ReservedSlugs;

/**
 * Chooses the slug of a new organization: derived from the name, never a
 * reserved word, unique across all organizations including archived and
 * deleted ones. A slug is chosen once and never regenerated (TEN-02).
 */
class OrganizationSlugs
{
    public function __construct(
        private readonly OrganizationNaming $naming,
        private readonly ReservedSlugs $reserved,
    ) {}

    /**
     * @throws InvalidOrganizationName
     */
    public function forNewOrganization(string $name): string
    {
        $base = $this->naming->slugFor($name);

        if ($base === '') {
            throw InvalidOrganizationName::hasNoUrlSlug();
        }

        $candidate = $base;
        $suffix = 1;

        while ($this->isUnavailable($candidate)) {
            $suffix++;
            $candidate = "{$base}-{$suffix}";
        }

        return $candidate;
    }

    private function isUnavailable(string $slug): bool
    {
        return $this->reserved->contains($slug)
            || Organization::withTrashed()->where('slug', $slug)->exists();
    }
}
