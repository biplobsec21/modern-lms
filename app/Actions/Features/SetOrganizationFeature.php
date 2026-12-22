<?php

declare(strict_types=1);

namespace App\Actions\Features;

use App\Domain\Features\FeatureLocked;
use App\Domain\Features\FeatureNotOffered;
use App\Domain\Features\FeatureSource;
use App\Enums\AuditAction;
use App\Enums\Feature;
use App\Models\Organization;
use App\Models\PlatformFeatureFlag;
use App\Models\User;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Features\Features;
use Illuminate\Support\Facades\DB;

/**
 * Switches an optional module on or off for one organization (ORG-11) and
 * records it in that organization's history (AUD-06). The choice stays in
 * force when the platform default changes later. Choosing the state the
 * organization has already chosen changes and records nothing.
 */
final readonly class SetOrganizationFeature
{
    public function __construct(
        private AuditLog $audit,
        private Features $features,
    ) {}

    /**
     * @throws FeatureNotOffered
     * @throws FeatureLocked
     */
    public function handle(User $actor, Organization $organization, Feature $feature, bool $enabled): void
    {
        if (! $this->features->isOfferedToOrganizations($feature)) {
            throw FeatureNotOffered::toOrganizations();
        }

        DB::transaction(function () use ($actor, $organization, $feature, $enabled): void {
            // Hold the platform's row, so a lock cannot arrive between the
            // check and the write, then read the state afresh.
            PlatformFeatureFlag::query()->where('feature', $feature->value)->lockForUpdate()->first();
            $this->features->flush();

            $before = $this->features->state($feature, $organization);

            if ($before->isLocked()) {
                throw FeatureLocked::byPlatform();
            }

            $row = $this->features->lockChoice($feature, $organization);

            if ($row !== null && $row->enabled === $enabled) {
                return;
            }

            $this->features->saveChoice($feature, $organization, $enabled, $row);

            $this->audit->record(
                $organization,
                AuditAction::FeatureChanged,
                AuditSubject::forFeature($feature),
                AuditChanges::between(
                    ['state' => $before->enabled ? 'on' : 'off', 'set_by' => $before->source->value],
                    ['state' => $enabled ? 'on' : 'off', 'set_by' => FeatureSource::OrganizationChoice->value],
                ),
                actor: $actor,
            );
        });

        $this->features->flush();
    }
}
