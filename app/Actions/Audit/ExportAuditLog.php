<?php

declare(strict_types=1);

namespace App\Actions\Audit;

use App\Domain\Audit\AuditExportTooLarge;
use App\Enums\AuditAction;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditExport;
use App\Support\Audit\AuditFilters;
use App\Support\Audit\AuditHistory;
use App\Support\Audit\AuditLog;

class ExportAuditLog
{
    public function __construct(
        private readonly AuditHistory $history,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Allow and record an export of the organization's audit history
     * (AUD-04, AUD-01). The caller authorizes the actor.
     *
     * The file holds the entries that existed before the export was
     * recorded, so the export's own entry is not part of it.
     *
     * @throws AuditExportTooLarge
     */
    public function handle(User $actor, Organization $organization, AuditFilters $filters): AuditExport
    {
        $max = (int) config('audit.export.max_rows', 10000);
        $entries = $this->history->query($organization, $filters);

        $count = (clone $entries)->count();

        if ($count > $max) {
            throw AuditExportTooLarge::matches($count, $max);
        }

        $lastSequence = (int) (clone $entries)->reorder()->max('sequence');

        $this->audit->record(
            $organization,
            AuditAction::AuditExported,
            metadata: [
                'filters' => array_filter($filters->toArray(), fn ($value) => $value !== null),
                'rows' => $count,
            ],
            actor: $actor,
        );

        return new AuditExport(
            $count,
            sprintf('audit-log-%s-%s.csv', $organization->slug, now($organization->timezone)->format('Y-m-d-His')),
            $entries->where('sequence', '<=', $lastSequence),
            $organization->timezone,
        );
    }
}
