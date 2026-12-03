<?php

declare(strict_types=1);

namespace App\Actions\Periods;

use App\Domain\Periods\InvalidPeriodDates;
use App\Domain\Periods\PeriodNameTaken;
use App\Enums\AuditAction;
use App\Models\AcademicPeriod;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class UpdateAcademicPeriod
{
    public function __construct(
        private readonly PeriodRecords $records,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Rename a period or move its days (ORG-14). One audit entry holds the
     * fields that changed; a save that changes nothing records nothing.
     *
     * @throws InvalidPeriodDates
     * @throws PeriodNameTaken
     */
    public function handle(User $actor, Organization $organization, AcademicPeriod $period, PeriodData $data): AcademicPeriod
    {
        return PeriodRecords::translatingNameRace(fn () => DB::transaction(function () use ($actor, $organization, $period, $data): AcademicPeriod {
            $period = AcademicPeriod::query()
                ->where('organization_id', $organization->id)
                ->whereKey($period->id)
                ->lockForUpdate()
                ->firstOrFail();

            $before = PeriodRecords::values($period);

            $period->fill($this->records->attributes($organization, $data, $period))->save();

            $changes = AuditChanges::between($before, PeriodRecords::values($period));

            if ($changes !== []) {
                $this->audit->record($organization, AuditAction::PeriodUpdated, AuditSubject::for($period), $changes, actor: $actor);
            }

            return $period;
        }));
    }
}
