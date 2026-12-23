<?php

namespace App\Http\Controllers\CourseOutline;

use App\Actions\CourseOutline\CreateModule;
use App\Actions\CourseOutline\DeleteModule;
use App\Actions\CourseOutline\ReorderOutline;
use App\Actions\CourseOutline\UpdateModule;
use App\Data\CourseOutline;
use App\Domain\Editing\EditConflict;
use App\Http\Controllers\Controller;
use App\Http\Requests\CourseOutline\ReorderOutlineRequest;
use App\Http\Requests\CourseOutline\SaveModuleRequest;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The course builder (CRS-04; openspec: course-outline): the outline page
 * for editors, saving a new order, and adding, renaming and deleting
 * modules. Whoever may edit the course's details may edit its outline.
 * {module} binds within the organization and must belong to {course}.
 */
class CourseOutlineController extends Controller
{
    public function edit(Organization $organization, Course $course): Response
    {
        Gate::authorize('update', [$course, $organization]);

        return Inertia::render('courses/outline', [
            'course' => CourseOutline::course($course),
            'outline' => CourseOutline::for($course),
            'limits' => CourseOutline::limits(),
        ]);
    }

    public function update(ReorderOutlineRequest $request, Organization $organization, Course $course, ReorderOutline $reorder): RedirectResponse
    {
        Gate::authorize('update', [$course, $organization]);

        // A stale order comes back as a domain conflict with its message;
        // see DomainExceptionResponse.
        $reorder->handle($this->actor($request), $organization, $course, $request->order());

        return $this->back($organization, $course, 'Order saved.');
    }

    public function storeModule(SaveModuleRequest $request, Organization $organization, Course $course, CreateModule $createModule): RedirectResponse
    {
        Gate::authorize('update', [$course, $organization]);

        $createModule->handle($this->actor($request), $organization, $course, $request->title(), $request->summary());

        return $this->back($organization, $course, 'Module created.');
    }

    public function updateModule(SaveModuleRequest $request, Organization $organization, Course $course, CourseModule $module, UpdateModule $updateModule): RedirectResponse
    {
        Gate::authorize('update', [$course, $organization]);
        abort_unless($module->course_id === $course->id, 404);

        try {
            $updateModule->handle($this->actor($request), $organization, $course, $module, $request->title(), $request->summary(), $request->lockVersion());
        } catch (EditConflict $conflict) {
            throw SaveModuleRequest::conflict($conflict);
        }

        return $this->back($organization, $course, 'Module updated.');
    }

    public function destroyModule(Request $request, Organization $organization, Course $course, CourseModule $module, DeleteModule $deleteModule): RedirectResponse
    {
        Gate::authorize('update', [$course, $organization]);
        abort_unless($module->course_id === $course->id, 404);

        $deleteModule->handle($this->actor($request), $organization, $course, $module);

        return $this->back($organization, $course, 'Module deleted.');
    }

    private function back(Organization $organization, Course $course, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __($message)]);

        return to_route('organization.courses.outline.edit', ['organization' => $organization->slug, 'course' => $course->public_id]);
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();

        abort_if(! $actor instanceof User, 403);

        return $actor;
    }
}
