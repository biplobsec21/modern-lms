<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Course;
use App\Models\CourseInstructor;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\Access;

/**
 * Who may see and change an organization's courses (CRS-01, CRS-02).
 *
 * Three permissions, checked through Access, which asks for an active
 * membership first (ROL-08): "view courses" shows every course; "author
 * courses" lets a person create a course and change one they own or
 * instruct; "manage courses" covers every course, its owner and the
 * categories. A course of another organization is never allowed.
 */
class CoursePolicy
{
    public function __construct(private readonly Access $access) {}

    public function viewAny(User $user, Organization $organization): bool
    {
        return $this->access->allows($user, Permission::ViewCourses, $organization);
    }

    public function view(User $user, Course $course, Organization $organization): bool
    {
        return $this->within($course, $organization) && $this->access->allows($user, Permission::ViewCourses, $organization);
    }

    public function create(User $user, Organization $organization): bool
    {
        return $this->manages($user, $organization) || $this->authors($user, $organization);
    }

    /**
     * Change the course's details.
     */
    public function update(User $user, Course $course, Organization $organization): bool
    {
        if (! $this->within($course, $organization)) {
            return false;
        }

        return $this->manages($user, $organization)
            || ($this->authors($user, $organization) && ($this->owns($user, $course) || $this->instructs($user, $course)));
    }

    /**
     * Change who instructs the course.
     */
    public function assignInstructors(User $user, Course $course, Organization $organization): bool
    {
        return $this->ownsOrManages($user, $course, $organization);
    }

    /**
     * Name the owner of a course, new or existing. Never the owner's own call.
     */
    public function assignOwner(User $user, Organization $organization): bool
    {
        return $this->manages($user, $organization);
    }

    public function delete(User $user, Course $course, Organization $organization): bool
    {
        return $this->ownsOrManages($user, $course, $organization);
    }

    public function manageCategories(User $user, Organization $organization): bool
    {
        return $this->manages($user, $organization);
    }

    private function ownsOrManages(User $user, Course $course, Organization $organization): bool
    {
        if (! $this->within($course, $organization)) {
            return false;
        }

        return $this->manages($user, $organization)
            || ($this->authors($user, $organization) && $this->owns($user, $course));
    }

    private function manages(User $user, Organization $organization): bool
    {
        return $this->access->allows($user, Permission::ManageCourses, $organization);
    }

    private function authors(User $user, Organization $organization): bool
    {
        return $this->access->allows($user, Permission::AuthorCourses, $organization);
    }

    private function within(Course $course, Organization $organization): bool
    {
        return $course->organization_id === $organization->id;
    }

    private function owns(User $user, Course $course): bool
    {
        return $course->owner_id === $user->id;
    }

    private function instructs(User $user, Course $course): bool
    {
        return CourseInstructor::query()
            ->where('organization_id', $course->organization_id)
            ->where('course_id', $course->id)
            ->where('user_id', $user->id)
            ->exists();
    }
}
