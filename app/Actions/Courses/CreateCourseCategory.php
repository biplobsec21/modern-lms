<?php

declare(strict_types=1);

namespace App\Actions\Courses;

use App\Domain\Courses\CategoryNameTaken;
use App\Enums\AuditAction;
use App\Models\CourseCategory;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class CreateCourseCategory
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Add a category to the organization's flat list (CRS-02).
     *
     * @throws CategoryNameTaken
     */
    public function handle(User $actor, Organization $organization, string $name): CourseCategory
    {
        return CategoryRecords::translatingNameRace(fn () => DB::transaction(function () use ($actor, $organization, $name): CourseCategory {
            $category = CourseCategory::query()->create([
                'organization_id' => $organization->id,
                'name' => CategoryRecords::name($organization, $name),
            ]);

            $this->audit->record($organization, AuditAction::CourseCategoryCreated, AuditSubject::for($category), actor: $actor);

            return $category;
        }));
    }
}
