<?php

declare(strict_types=1);

namespace App\Actions\Periods;

use App\Enums\AuditAction;
use App\Models\AcademicPeriod;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class DeleteAcademicPeriod
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Delete a period (ORG-14). Nothing references periods yet; later
     * references add their own "in use" checks.
     */
    public function handle(User $actor, Organization $organization, AcademicPeriod $period): void
    {
        DB::transaction(function () use ($actor, $organization, $period): void {
            $period = AcademicPeriod::query()
                ->where('organization_id', $organization->id)
                ->whereKey($period->id)
                ->lockForUpdate()
                ->firstOrFail();

            $before = PeriodRecords::values($period);
            $subject = AuditSubject::for($period);

            $period->delete();

            $this->audit->record($organization, AuditAction::PeriodDeleted, $subject, AuditChanges::between($before, []), actor: $actor);
        });
    }
}
