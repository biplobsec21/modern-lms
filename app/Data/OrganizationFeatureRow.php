<?php

namespace App\Data;

use App\Enums\Feature;
use App\Models\Organization;
use App\Support\Features\Features;

/**
 * An optional module as an organization's features page sees it (ORG-11):
 * whether it is on, where that comes from, and whether the platform manages
 * it.
 */
readonly class OrganizationFeatureRow
{
    public function __construct(
        public string $key,
        public string $label,
        public string $summary,
        public bool $enabled,
        public string $source,
        public bool $locked,
    ) {}

    /**
     * The modules the organization may see: built, and not kept for the
     * platform alone.
     *
     * @return list<self>
     */
    public static function for(Organization $organization, Features $features): array
    {
        $rows = [];

        foreach (Feature::cases() as $feature) {
            if (! $features->isOfferedToOrganizations($feature)) {
                continue;
            }

            $state = $features->state($feature, $organization);

            $rows[] = new self(
                key: $feature->value,
                label: __($feature->label()),
                summary: __($feature->summary()),
                enabled: $state->enabled,
                source: $state->source->value,
                locked: $state->isLocked(),
            );
        }

        return $rows;
    }
}
