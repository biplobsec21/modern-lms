<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Enums\AuditAction;
use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/**
 * Removes audit entries older than their retention period (AUD-05, AUD-09).
 *
 * This is the one place that deletes audit entries, and it does so across
 * organizations on purpose: retention is a platform rule, not an action
 * inside one organization. It runs on the audit maintenance connection,
 * which in production is the only account with DELETE on the audit tables,
 * and sets @lms_audit_retention so the database triggers let it through.
 *
 * Entries are removed oldest first, so every history keeps an unbroken tail
 * and verification starts from its oldest remaining entry (AUD-07).
 */
final class AuditRetention
{
    private const int CHUNK = 1000;

    public function __construct(private readonly AuditLog $audit) {}

    /**
     * @throws RetentionTooShort
     */
    public function assertPeriods(): void
    {
        $minimum = (int) config('audit.retention.minimum_months', 12);

        foreach (['organization', 'platform'] as $history) {
            $months = (int) config("audit.retention.{$history}_months");

            if ($months < $minimum) {
                throw RetentionTooShort::below($history, $months, $minimum);
            }
        }
    }

    /**
     * @throws RetentionTooShort
     */
    public function run(): RetentionResult
    {
        $this->assertPeriods();

        $now = CarbonImmutable::now();
        $organizationCutoff = $now->subMonthsNoOverflow((int) config('audit.retention.organization_months'));
        $platformCutoff = $now->subMonthsNoOverflow((int) config('audit.retention.platform_months'));

        $connection = DB::connection((string) config('audit.maintenance_connection'));
        $connection->statement('SET @lms_audit_retention = 1');

        try {
            $organizationRemoved = $this->deleteOlderThan($connection, 'audit_logs', $organizationCutoff);
            $platformRemoved = $this->deleteOlderThan($connection, 'platform_audit_logs', $platformCutoff);
        } finally {
            $connection->statement('SET @lms_audit_retention = NULL');
        }

        $this->audit->recordPlatform(AuditAction::AuditRetentionRun, metadata: [
            'organization_cutoff' => $organizationCutoff,
            'platform_cutoff' => $platformCutoff,
            'organization_removed' => $organizationRemoved,
            'platform_removed' => $platformRemoved,
        ]);

        return new RetentionResult($organizationCutoff, $platformCutoff, $organizationRemoved, $platformRemoved);
    }

    private function deleteOlderThan(Connection $connection, string $table, CarbonImmutable $cutoff): int
    {
        $removed = 0;

        do {
            $deleted = $connection->table($table)
                ->where('occurred_at', '<', $cutoff->format('Y-m-d H:i:s.u'))
                ->orderBy('id')
                ->limit(self::CHUNK)
                ->delete();

            $removed += $deleted;
        } while ($deleted === self::CHUNK);

        return $removed;
    }
}
