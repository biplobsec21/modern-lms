<?php

declare(strict_types=1);

namespace App\Actions\CourseOutline;

use App\Domain\Editing\EditConflict;
use App\Enums\AuditAction;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Audit\ListChanges;
use App\Support\Courses\OutlineRecords;
use App\Support\Editing\EditLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UpdateModule
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Change a module's title or summary (CRS-04). A save that changes
     * nothing records nothing. A save based on an out-of-date copy is
     * refused.
     *
     * @param  int|null  $lockVersion  the module's change counter as the form loaded it; null skips the check
     *
     * @throws EditConflict
     */
    public function handle(User $actor, Organization $organization, Course $course, CourseModule $module, string $title, ?string $summary = null, ?int $lockVersion = null): CourseModule
    {
        return DB::transaction(function () use ($actor, $organization, $course, $module, $title, $summary, $lockVersion): CourseModule {
            $course = OutlineRecords::lockCourse($organization, $course);
            $module = OutlineRecords::moduleOf($course, $module);
            EditLock::assertCurrent($module, $lockVersion);
            $before = OutlineRecords::moduleSnapshot($module);
            $summary = trim((string) $summary);

            $module->fill(['title' => Str::squish($title), 'summary' => $summary === '' ? null : $summary])->save();

            $changes = ListChanges::between($before, OutlineRecords::moduleSnapshot($module), long: OutlineRecords::MODULE_LONG);

            if ($changes !== []) {
                EditLock::bump($module);

                $this->audit->record(
                    $organization,
                    AuditAction::CourseModuleUpdated,
                    AuditSubject::for($module),
                    $changes,
                    metadata: ['course_code' => $course->code],
                    actor: $actor,
                );
            }

            return $module;
        });
    }
}
