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

class CreateAcademicPeriod
{
    public function __construct(
        private readonly PeriodRecords $records,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Add an academic or training period to the organization (ORG-14).
     * Periods may overlap; names are unique ignoring case and spaces.
     *
     * @throws InvalidPeriodDates
     * @throws PeriodNameTaken
     */
    public function handle(User $actor, Organization $organization, PeriodData $data): AcademicPeriod
    {
        return PeriodRecords::translatingNameRace(fn () => DB::transaction(function () use ($actor, $organization, $data): AcademicPeriod {
            $period = AcademicPeriod::query()->create([
                'organization_id' => $organization->id,
                ...$this->records->attributes($organization, $data),
            ]);

            $this->audit->record(
                $organization,
                AuditAction::PeriodCreated,
                AuditSubject::for($period),
                AuditChanges::between([], PeriodRecords::values($period)),
                actor: $actor,
            );

            return $period;
        }));
    }
}
