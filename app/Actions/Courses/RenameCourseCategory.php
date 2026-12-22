<?php

declare(strict_types=1);

namespace App\Actions\Courses;

use App\Domain\Courses\CategoryNameTaken;
use App\Enums\AuditAction;
use App\Models\CourseCategory;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class RenameCourseCategory
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Rename a category (CRS-02). The same name again records nothing.
     *
     * @throws CategoryNameTaken
     */
    public function handle(User $actor, Organization $organization, CourseCategory $category, string $name): CourseCategory
    {
        return CategoryRecords::translatingNameRace(fn () => DB::transaction(function () use ($actor, $organization, $category, $name): CourseCategory {
            $category = CourseCategory::query()
                ->where('organization_id', $organization->id)
                ->whereKey($category->id)
                ->lockForUpdate()
                ->firstOrFail();

            $previous = $category->name;

            $category->fill(['name' => CategoryRecords::name($organization, $name, $category)])->save();

            $changes = AuditChanges::between(['name' => $previous], ['name' => $category->name]);

            if ($changes !== []) {
                $this->audit->record($organization, AuditAction::CourseCategoryRenamed, AuditSubject::for($category), $changes, actor: $actor);
            }

            return $category;
        }));
    }
}
