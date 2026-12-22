<?php

declare(strict_types=1);

namespace App\Actions\Programs;

use App\Domain\DomainException;
use App\Enums\AuditAction;
use App\Models\Organization;
use App\Models\Program;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Audit\ListChanges;
use App\Support\Programs\ProgramRecords;
use Illuminate\Support\Facades\DB;

class CreateProgram
{
    public function __construct(
        private readonly ProgramRecords $records,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Add a draft program to the organization (CRS-03). The actor owns it
     * unless the data names another eligible member.
     *
     * @throws DomainException
     */
    public function handle(User $actor, Organization $organization, ProgramData $data): Program
    {
        return ProgramRecords::translatingCodeRace(fn () => DB::transaction(function () use ($actor, $organization, $data): Program {
            $program = Program::query()->create([
                'organization_id' => $organization->id,
                ...$this->records->attributes($organization, $data),
                'owner_id' => $this->records->owner($organization, $data->owner, $actor)->id,
            ]);

            $this->records->syncOutcomes($program, $data->outcomes);
            $this->records->syncCourses($program, $data->courses);

            $this->audit->record(
                $organization,
                AuditAction::ProgramCreated,
                AuditSubject::for($program),
                // The order of a new program is its list of courses: not recorded twice.
                ListChanges::between([], array_diff_key(ProgramRecords::snapshot($program), ['course_order' => true]), ProgramRecords::LISTS, ProgramRecords::LONG),
                actor: $actor,
            );

            return $program;
        }));
    }
}
