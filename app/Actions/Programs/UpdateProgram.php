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

class UpdateProgram
{
    public function __construct(
        private readonly ProgramRecords $records,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Change a program's details, outcomes and courses (CRS-03). One audit
     * entry holds what changed; a save that changes nothing records nothing.
     * The owner stays unless the data names another.
     *
     * @throws DomainException
     */
    public function handle(User $actor, Organization $organization, Program $program, ProgramData $data): Program
    {
        return ProgramRecords::translatingCodeRace(fn () => DB::transaction(function () use ($actor, $organization, $program, $data): Program {
            $program = Program::query()
                ->where('organization_id', $organization->id)
                ->whereKey($program->id)
                ->lockForUpdate()
                ->firstOrFail();

            $before = ProgramRecords::snapshot($program);

            $program->fill($this->records->attributes($organization, $data, $program));

            if ($data->owner !== null) {
                $program->owner_id = $this->records->owner($organization, $data->owner, $program->owner)->id;
            }

            $program->save();

            $this->records->syncOutcomes($program, $data->outcomes);
            $this->records->syncCourses($program, $data->courses);

            $changes = ListChanges::between($before, ProgramRecords::snapshot($program), ProgramRecords::LISTS, ProgramRecords::LONG);

            if ($changes !== []) {
                $this->audit->record($organization, AuditAction::ProgramUpdated, AuditSubject::for($program), $changes, actor: $actor);
            }

            return $program;
        }));
    }
}
