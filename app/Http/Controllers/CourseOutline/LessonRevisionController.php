<?php

namespace App\Http\Controllers\CourseOutline;

use App\Actions\CourseOutline\RestoreLessonRevision;
use App\Data\CourseOutline;
use App\Data\LessonRevisionDetails;
use App\Domain\Editing\EditConflict;
use App\Http\Controllers\Controller;
use App\Http\Requests\CourseOutline\RestoreRevisionRequest;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonRevision;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The saved states of a lesson (CRS-15; openspec: lesson-revisions). The
 * people who write the course read any revision; restoring one is editing
 * the lesson, so it asks for the same right and the course must be open for
 * editing. {revision} binds within the organization and must belong to
 * {lesson}, which must belong to {course}.
 */
class LessonRevisionController extends Controller
{
    public function show(Request $request, Organization $organization, Course $course, Lesson $lesson, LessonRevision $revision): Response
    {
        Gate::authorize('author', [$course, $organization]);
        $this->belong($course, $lesson, $revision);

        return Inertia::render('courses/lessons/revisions/show', [
            'course' => CourseOutline::course($course),
            'revision' => LessonRevisionDetails::summary($revision, $lesson),
            'lesson' => LessonRevisionDetails::lesson($revision, $lesson, $this->actor($request), $organization),
            'can' => ['restore' => Gate::allows('update', [$course, $organization]) && $revision->number !== $lesson->lock_version],
        ]);
    }

    public function restore(RestoreRevisionRequest $request, Organization $organization, Course $course, Lesson $lesson, LessonRevision $revision, RestoreLessonRevision $restore): RedirectResponse
    {
        Gate::authorize('update', [$course, $organization]);
        $this->belong($course, $lesson, $revision);

        try {
            $restore->handle($this->actor($request), $organization, $course, $lesson, $revision, $request->lockVersion());
        } catch (EditConflict $conflict) {
            throw RestoreRevisionRequest::conflict($conflict);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Revision :number restored.', ['number' => $revision->number])]);

        return to_route('organization.courses.lessons.show', [
            'organization' => $organization->slug,
            'course' => $course->public_id,
            'lesson' => $lesson->public_id,
        ]);
    }

    private function belong(Course $course, Lesson $lesson, LessonRevision $revision): void
    {
        abort_unless($lesson->course_id === $course->id && $revision->lesson_id === $lesson->id, 404);
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();

        abort_if(! $actor instanceof User, 403);

        return $actor;
    }
}
