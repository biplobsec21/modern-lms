<?php

namespace App\Data;

use App\Enums\Feature;
use App\Support\Features\Features;

/**
 * An optional module as the platform console's features page sees it
 * (ORG-11): its catalogue entry, what the platform has set, and whether the
 * module is built.
 */
readonly class PlatformFeatureRow
{
    /**
     * @param  list<string>  $requirements
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $summary,
        public array $requirements,
        public bool $catalogueDefault,
        public bool $enabled,
        public bool $locked,
        public bool $available,
        public bool $platformOnly,
    ) {}

    public static function from(Feature $feature, Features $features): self
    {
        $setting = $features->platformSetting($feature);

        return new self(
            key: $feature->value,
            label: __($feature->label()),
            summary: __($feature->summary()),
            requirements: $feature->requirements(),
            catalogueDefault: $feature->enabledByDefault(),
            // The default in force: what the platform set, else the catalogue default.
            enabled: $setting === null ? $feature->enabledByDefault() : $setting->enabled,
            locked: $setting !== null && $setting->locked,
            available: $features->isAvailable($feature),
            platformOnly: $feature->isPlatformOnly(),
        );
    }

    /**
     * Every flag of the catalogue, in catalogue order.
     *
     * @return list<self>
     */
    public static function all(Features $features): array
    {
        return array_map(fn (Feature $feature): self => self::from($feature, $features), Feature::cases());
    }
}
