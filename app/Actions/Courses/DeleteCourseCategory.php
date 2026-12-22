<?php

declare(strict_types=1);

namespace App\Actions\Courses;

use App\Enums\AuditAction;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Facades\DB;

class DeleteCourseCategory
{
    public function __construct(private readonly AuditLog $audit) {}

    /**
     * Delete a category (CRS-02). Its courses stay, without a category.
     */
    public function handle(User $actor, Organization $organization, CourseCategory $category): void
    {
        DB::transaction(function () use ($actor, $organization, $category): void {
            $category = CourseCategory::query()
                ->where('organization_id', $organization->id)
                ->whereKey($category->id)
                ->lockForUpdate()
                ->firstOrFail();

            $courses = Course::query()->where('course_category_id', $category->id)->get();

            foreach ($courses as $course) {
                $course->fill(['course_category_id' => null])->save();
            }

            $subject = AuditSubject::for($category);

            $category->delete();

            $this->audit->record(
                $organization,
                AuditAction::CourseCategoryDeleted,
                $subject,
                metadata: ['courses' => $courses->count()],
                actor: $actor,
            );
        });
    }
}
