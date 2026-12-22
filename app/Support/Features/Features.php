<?php

declare(strict_types=1);

namespace App\Support\Features;

use App\Domain\Features\FeatureResolution;
use App\Domain\Features\FeatureState;
use App\Enums\Feature;
use App\Models\Organization;
use App\Models\OrganizationFeatureFlag;
use App\Models\PlatformFeatureFlag;
use App\Support\Tenancy\CurrentOrganization;

/**
 * The one place that answers "is this module on for this organization"
 * (ORG-11; openspec: feature-flags).
 *
 * The organization is always an argument, never the current one, so routes,
 * Actions and jobs can all ask. The order of the answer is in
 * App\Domain\Features\FeatureResolution; a module that is not on the
 * lms.features.available list is off whatever is stored.
 *
 * Bound as a scoped singleton: each request or job reads the platform rows
 * once and each organization's rows once. Nothing is cached between
 * requests, so a change applies on the next request. The Actions that
 * change a flag call flush().
 */
final class Features
{
    /** @var array<string, PlatformSetting>|null keyed by flag key */
    private ?array $platform = null;

    /** @var array<int, array<string, bool>> organization id => flag key => choice */
    private array $choices = [];

    public function __construct(private readonly CurrentOrganization $current) {}

    public function enabled(Feature $feature, Organization $organization): bool
    {
        return $this->state($feature, $organization)->enabled;
    }

    public function state(Feature $feature, Organization $organization): FeatureState
    {
        $available = $this->isAvailable($feature);
        $platform = $available ? $this->platformSetting($feature) : null;

        return FeatureResolution::resolve(
            available: $available,
            platformEnabled: $platform?->enabled,
            platformLocked: $platform !== null && $platform->locked,
            // A platform-only flag has no organization level.
            organizationChoice: $available && ! $feature->isPlatformOnly() ? $this->choice($feature, $organization) : null,
            catalogueDefault: $feature->enabledByDefault(),
        );
    }

    /**
     * Every module that is on for the organization.
     *
     * @return list<Feature>
     */
    public function enabledFor(Organization $organization): array
    {
        return array_values(array_filter(
            Feature::cases(),
            fn (Feature $feature): bool => $this->enabled($feature, $organization),
        ));
    }

    /**
     * Whether the platform contains the module. The change that builds a
     * module adds its key to the list in config/lms.php.
     */
    public function isAvailable(Feature $feature): bool
    {
        return in_array($feature->value, (array) config('lms.features.available', []), true);
    }

    /**
     * Whether an organization sees the flag on its features page and may
     * switch it while it is unlocked.
     */
    public function isOfferedToOrganizations(Feature $feature): bool
    {
        return $this->isAvailable($feature) && ! $feature->isPlatformOnly();
    }

    /**
     * What the platform has set, or null when it never set the flag.
     */
    public function platformSetting(Feature $feature): ?PlatformSetting
    {
        $this->platform ??= $this->loadPlatform();

        return $this->platform[$feature->value] ?? null;
    }

    /**
     * The organization's own choice, or null when it never chose.
     */
    public function choice(Feature $feature, Organization $organization): ?bool
    {
        $this->choices[$organization->id] ??= $this->loadChoices($organization);

        return $this->choices[$organization->id][$feature->value] ?? null;
    }

    /**
     * The organization's stored choice, locked for the rest of the
     * transaction, or null when it never chose.
     */
    public function lockChoice(Feature $feature, Organization $organization): ?OrganizationFeatureFlag
    {
        return $this->current->runAs($organization, fn (): ?OrganizationFeatureFlag => OrganizationFeatureFlag::query()
            ->where('feature', $feature->value)
            ->lockForUpdate()
            ->first());
    }

    /**
     * Store the organization's choice inside that organization.
     */
    public function saveChoice(Feature $feature, Organization $organization, bool $enabled, ?OrganizationFeatureFlag $row = null): void
    {
        $this->current->runAs($organization, function () use ($feature, $organization, $enabled, $row): void {
            $row ??= new OrganizationFeatureFlag(['organization_id' => $organization->id, 'feature' => $feature]);

            $row->fill(['enabled' => $enabled])->save();
        });

        $this->flush();
    }

    /**
     * Forget what was loaded, after a flag changed.
     */
    public function flush(): void
    {
        $this->platform = null;
        $this->choices = [];
    }

    /**
     * @return array<string, PlatformSetting>
     */
    private function loadPlatform(): array
    {
        $settings = [];

        // Read without the enum cast: a row of a removed key is skipped, not an error.
        $rows = PlatformFeatureFlag::query()
            ->toBase()
            ->whereIn('feature', self::keys())
            ->get(['feature', 'enabled', 'locked']);

        foreach ($rows as $row) {
            $settings[(string) $row->feature] = new PlatformSetting((bool) $row->enabled, (bool) $row->locked);
        }

        return $settings;
    }

    /**
     * @return array<string, bool>
     */
    private function loadChoices(Organization $organization): array
    {
        return $this->current->runAs($organization, function (): array {
            $choices = [];

            $rows = OrganizationFeatureFlag::query()
                ->toBase()
                ->whereIn('feature', self::keys())
                ->get(['feature', 'enabled']);

            foreach ($rows as $row) {
                $choices[(string) $row->feature] = (bool) $row->enabled;
            }

            return $choices;
        });
    }

    /**
     * @return list<string>
     */
    private static function keys(): array
    {
        return array_map(fn (Feature $feature): string => $feature->value, Feature::cases());
    }
}
