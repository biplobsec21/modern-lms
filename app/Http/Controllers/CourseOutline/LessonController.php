<?php

namespace App\Http\Controllers\CourseOutline;

use App\Actions\CourseOutline\CreateLesson;
use App\Actions\CourseOutline\DeleteLesson;
use App\Actions\CourseOutline\UpdateLesson;
use App\Data\CourseOutline;
use App\Data\LessonDetails;
use App\Domain\Courses\InvalidLessonLink;
use App\Domain\Courses\LessonImageNotUsable;
use App\Domain\Courses\OutlineLimitExceeded;
use App\Domain\Editing\EditConflict;
use App\Domain\RichText\DocumentTooLarge;
use App\Domain\RichText\InvalidDocument;
use App\Http\Controllers\Controller;
use App\Http\Requests\CourseOutline\SaveLessonRequest;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Lesson;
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
 * Lessons of a course (CRS-05, CRS-06; openspec: course-outline). Anyone
 * who may view courses opens a lesson; whoever may edit the course's
 * details creates, edits and deletes lessons. {module} and {lesson} bind
 * within the organization and must belong to {course}.
 */
class LessonController extends Controller
{
    public function create(Organization $organization, Course $course, CourseModule $module): Response
    {
        Gate::authorize('update', [$course, $organization]);
        abort_unless($module->course_id === $course->id, 404);

        return Inertia::render('courses/lessons/create', [
            'course' => CourseOutline::course($course),
            'module' => ['id' => $module->public_id, 'title' => $module->title],
            'types' => CourseOutline::lessonTypes(),
            'limits' => CourseOutline::limits(),
            'editor' => CourseOutline::editor(),
        ]);
    }

    public function store(SaveLessonRequest $request, Organization $organization, Course $course, CourseModule $module, CreateLesson $createLesson): RedirectResponse
    {
        Gate::authorize('update', [$course, $organization]);
        abort_unless($module->course_id === $course->id, 404);

        $lesson = $this->withFieldErrors(fn (): Lesson => $createLesson->handle($this->actor($request), $organization, $course, $module, $request->toData()));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Lesson created.')]);

        return $this->toLesson($organization, $course, $lesson);
    }

    public function show(Request $request, Organization $organization, Course $course, Lesson $lesson): Response
    {
        Gate::authorize('view', [$course, $organization]);
        abort_unless($lesson->course_id === $course->id, 404);

        $canUpdate = Gate::allows('update', [$course, $organization]);

        return Inertia::render('courses/lessons/show', [
            'course' => CourseOutline::course($course),
            'lesson' => LessonDetails::from(
                $lesson,
                $this->actor($request),
                $organization,
                withReport: $canUpdate,
                withRevisions: Gate::allows('author', [$course, $organization]),
            ),
            'can' => ['update' => $canUpdate],
        ]);
    }

    public function edit(Request $request, Organization $organization, Course $course, Lesson $lesson): Response
    {
        Gate::authorize('update', [$course, $organization]);
        abort_unless($lesson->course_id === $course->id, 404);

        return Inertia::render('courses/lessons/edit', [
            'course' => CourseOutline::course($course),
            'lesson' => LessonDetails::from($lesson, $this->actor($request), $organization, withReport: true),
            'types' => CourseOutline::lessonTypes(),
            'limits' => CourseOutline::limits(),
            'editor' => CourseOutline::editor(),
        ]);
    }

    public function update(SaveLessonRequest $request, Organization $organization, Course $course, Lesson $lesson, UpdateLesson $updateLesson): RedirectResponse
    {
        Gate::authorize('update', [$course, $organization]);
        abort_unless($lesson->course_id === $course->id, 404);

        $this->withFieldErrors(fn (): Lesson => $updateLesson->handle($this->actor($request), $organization, $course, $lesson, $request->toData()));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Lesson updated.')]);

        return $this->toLesson($organization, $course, $lesson);
    }

    public function destroy(Request $request, Organization $organization, Course $course, Lesson $lesson, DeleteLesson $deleteLesson): RedirectResponse
    {
        Gate::authorize('update', [$course, $organization]);
        abort_unless($lesson->course_id === $course->id, 404);

        $deleteLesson->handle($this->actor($request), $organization, $course, $lesson);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Lesson deleted.')]);

        return to_route('organization.courses.outline.edit', ['organization' => $organization->slug, 'course' => $course->public_id]);
    }

    /**
     * Show the Action's refusals on the form field they concern.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $save
     * @return TReturn
     */
    private function withFieldErrors(Closure $save): mixed
    {
        // A full module is not about any one field: it comes back as a
        // domain conflict with its message; see DomainExceptionResponse.
        try {
            return $save();
        } catch (EditConflict $conflict) {
            throw SaveLessonRequest::conflict($conflict);
        } catch (InvalidLessonLink $exception) {
            throw ValidationException::withMessages(['url' => __($exception->getMessage())]);
        } catch (InvalidDocument|DocumentTooLarge|LessonImageNotUsable $exception) {
            throw ValidationException::withMessages(['body' => __($exception->getMessage(), $exception->replacements())]);
        } catch (OutlineLimitExceeded $exception) {
            // Too many images is about the body; a full module is not.
            if ($exception->getMessage() !== OutlineLimitExceeded::images()->getMessage()) {
                throw $exception;
            }

            throw ValidationException::withMessages(['body' => __($exception->getMessage(), $exception->replacements())]);
        }
    }

    private function toLesson(Organization $organization, Course $course, Lesson $lesson): RedirectResponse
    {
        return to_route('organization.courses.lessons.show', [
            'organization' => $organization->slug,
            'course' => $course->public_id,
            'lesson' => $lesson->public_id,
        ]);
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();

        abort_if(! $actor instanceof User, 403);

        return $actor;
    }
}
