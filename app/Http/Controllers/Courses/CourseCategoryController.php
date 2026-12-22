<?php

namespace App\Http\Controllers\Courses;

use App\Actions\Courses\CreateCourseCategory;
use App\Actions\Courses\DeleteCourseCategory;
use App\Actions\Courses\RenameCourseCategory;
use App\Domain\Courses\CategoryNameTaken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Courses\SaveCourseCategoryRequest;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Organization;
use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The organization's course categories (CRS-02; openspec: courses,
 * "Categories"): a flat list kept by holders of "manage courses".
 * {category} binds only this organization's categories.
 */
class CourseCategoryController extends Controller
{
    public function index(Organization $organization): Response
    {
        Gate::authorize('manageCategories', [Course::class, $organization]);

        return Inertia::render('courses/categories', [
            'categories' => CourseCategory::query()
                ->withCount('courses')
                ->orderBy('name')
                ->get()
                ->map(fn (CourseCategory $category): array => [
                    'id' => $category->public_id,
                    'name' => $category->name,
                    'courses' => (int) $category->getAttribute('courses_count'),
                ])
                ->all(),
        ]);
    }

    public function store(SaveCourseCategoryRequest $request, Organization $organization, CreateCourseCategory $createCategory): RedirectResponse
    {
        Gate::authorize('manageCategories', [Course::class, $organization]);

        $this->withFieldErrors(fn () => $createCategory->handle($this->actor($request), $organization, $request->name()));

        return $this->back($organization, 'Category created.');
    }

    public function update(SaveCourseCategoryRequest $request, Organization $organization, CourseCategory $category, RenameCourseCategory $renameCategory): RedirectResponse
    {
        Gate::authorize('manageCategories', [Course::class, $organization]);

        $this->withFieldErrors(fn () => $renameCategory->handle($this->actor($request), $organization, $category, $request->name()));

        return $this->back($organization, 'Category renamed.');
    }

    public function destroy(Request $request, Organization $organization, CourseCategory $category, DeleteCourseCategory $deleteCategory): RedirectResponse
    {
        Gate::authorize('manageCategories', [Course::class, $organization]);

        $deleteCategory->handle($this->actor($request), $organization, $category);

        return $this->back($organization, 'Category deleted.');
    }

    private function withFieldErrors(Closure $save): void
    {
        try {
            $save();
        } catch (CategoryNameTaken $exception) {
            throw ValidationException::withMessages(['name' => __($exception->getMessage())]);
        }
    }

    private function back(Organization $organization, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __($message)]);

        return to_route('organization.course-categories.index', ['organization' => $organization->slug]);
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();

        abort_if(! $actor instanceof User, 403);

        return $actor;
    }
}
