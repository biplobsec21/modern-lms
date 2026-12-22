<?php

declare(strict_types=1);

namespace App\Actions\Features;

use App\Enums\AuditAction;
use App\Enums\Feature;
use App\Models\PlatformFeatureFlag;
use App\Models\User;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Features\Features;
use Illuminate\Support\Facades\DB;

/**
 * Sets the platform default and lock of an optional module (ORG-11) and
 * records it in the platform history (AUD-06). A locked flag has the
 * platform's state in every organization. Setting what is already in force
 * changes and records nothing.
 *
 * Only platform administrators reach this, through the console routes.
 */
final readonly class SetPlatformFeature
{
    public function __construct(
        private AuditLog $audit,
        private Features $features,
    ) {}

    public function handle(User $actor, Feature $feature, bool $enabled, bool $locked): void
    {
        DB::transaction(function () use ($actor, $feature, $enabled, $locked): void {
            $row = PlatformFeatureFlag::query()
                ->where('feature', $feature->value)
                ->lockForUpdate()
                ->first();

            // Without a row the catalogue default is in force, unlocked.
            $changes = AuditChanges::between(
                self::values($row === null ? $feature->enabledByDefault() : $row->enabled, $row !== null && $row->locked),
                self::values($enabled, $locked),
            );

            if ($changes === []) {
                return;
            }

            $row ??= new PlatformFeatureFlag(['feature' => $feature]);
            $row->fill(['enabled' => $enabled, 'locked' => $locked])->save();

            $this->audit->recordPlatform(
                AuditAction::PlatformFeatureChanged,
                AuditSubject::forFeature($feature),
                $changes,
                actor: $actor,
            );
        });

        $this->features->flush();
    }

    /**
     * @return array{default: string, locked: string}
     */
    private static function values(bool $enabled, bool $locked): array
    {
        return ['default' => $enabled ? 'on' : 'off', 'locked' => $locked ? 'yes' : 'no'];
    }
}
