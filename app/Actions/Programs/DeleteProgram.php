<?php

declare(strict_types=1);

namespace App\Actions\Programs;

use App\Enums\AuditAction;
use App\Models\Organization;
use App\Models\Program;
use App\Models\ProgramCourse;
use App\Models\ProgramOutcome;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class DeleteProgram
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Delete a draft program with its outcomes and course links (CRS-03).
     * Its courses stay.
     */
    public function handle(User $actor, Organization $organization, Program $program): void
    {
        DB::transaction(function () use ($actor, $organization, $program): void {
            $program = Program::query()
                ->where('organization_id', $organization->id)
                ->whereKey($program->id)
                ->lockForUpdate()
                ->firstOrFail();

            $subject = AuditSubject::for($program);

            foreach ([ProgramOutcome::class, ProgramCourse::class] as $child) {
                $child::query()->where('program_id', $program->id)->get()->each->delete();
            }

            $program->delete();

            $this->audit->record($organization, AuditAction::ProgramDeleted, $subject, actor: $actor);
        });
    }
}
