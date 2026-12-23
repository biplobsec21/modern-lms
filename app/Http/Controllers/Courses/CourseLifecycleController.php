<?php

namespace App\Http\Controllers\Courses;

use App\Actions\CourseLifecycle\ArchiveCourse;
use App\Actions\CourseLifecycle\PublishCourse;
use App\Actions\CourseLifecycle\RestoreCourse;
use App\Actions\CourseLifecycle\ResumeCourse;
use App\Actions\CourseLifecycle\RetireCourse;
use App\Actions\CourseLifecycle\ReturnCourseFromReview;
use App\Actions\CourseLifecycle\SubmitCourseForReview;
use App\Actions\CourseLifecycle\SuspendCourse;
use App\Actions\CourseLifecycle\WithdrawCourseReview;
use App\Domain\Courses\CourseNotReady;
use App\Http\Controllers\Controller;
use App\Http\Requests\CourseLifecycle\CourseMoveRequest;
use App\Models\Course;
use App\Models\Organization;
use App\Models\User;
use App\Support\Courses\PublicationCheck;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * The steps in the life of a course (CRS-01, CRS-08; openspec:
 * course-lifecycle). Submitting and withdrawing are for the people who
 * write the course; every other step needs "publish courses". Whether a
 * step is allowed for the course as it stands is the Action's decision.
 */
class CourseLifecycleController extends Controller
{
    public function submit(CourseMoveRequest $request, Organization $organization, Course $course, SubmitCourseForReview $submit): RedirectResponse
    {
        Gate::authorize('author', [$course, $organization]);

        $this->whenReady(fn () => $submit->handle($this->actor($request), $organization, $course, $request->note()));

        return $this->done($organization, $course, 'Course submitted for review.');
    }

    public function withdraw(Request $request, Organization $organization, Course $course, WithdrawCourseReview $withdraw): RedirectResponse
    {
        Gate::authorize('withdrawReview', [$course, $organization]);

        $withdraw->handle($this->actor($request), $organization, $course);

        return $this->done($organization, $course, 'Review withdrawn. The course can be edited again.');
    }

    public function sendBack(CourseMoveRequest $request, Organization $organization, Course $course, ReturnCourseFromReview $return): RedirectResponse
    {
        Gate::authorize('publish', [$course, $organization]);

        $return->handle($this->actor($request), $organization, $course, $request->note());

        return $this->done($organization, $course, 'Course sent back with your note.');
    }

    public function publish(CourseMoveRequest $request, Organization $organization, Course $course, PublishCourse $publish): RedirectResponse
    {
        Gate::authorize('publish', [$course, $organization]);

        $version = $this->whenReady(fn () => $publish->handle($this->actor($request), $organization, $course, $request->note()));

        return $this->done($organization, $course, 'Version :number published.', ['number' => $version->number]);
    }

    public function suspend(CourseMoveRequest $request, Organization $organization, Course $course, SuspendCourse $suspend): RedirectResponse
    {
        Gate::authorize('publish', [$course, $organization]);

        $suspend->handle($this->actor($request), $organization, $course, $request->note());

        return $this->done($organization, $course, 'Course suspended.');
    }

    public function resume(Request $request, Organization $organization, Course $course, ResumeCourse $resume): RedirectResponse
    {
        Gate::authorize('publish', [$course, $organization]);

        $resume->handle($this->actor($request), $organization, $course);

        return $this->done($organization, $course, 'Course resumed.');
    }

    public function archive(Request $request, Organization $organization, Course $course, ArchiveCourse $archive): RedirectResponse
    {
        Gate::authorize('publish', [$course, $organization]);

        $archive->handle($this->actor($request), $organization, $course);

        return $this->done($organization, $course, 'Course archived.');
    }

    public function restore(Request $request, Organization $organization, Course $course, RestoreCourse $restore): RedirectResponse
    {
        Gate::authorize('publish', [$course, $organization]);

        $restore->handle($this->actor($request), $organization, $course);

        return $this->done($organization, $course, 'Course restored.');
    }

    public function retire(CourseMoveRequest $request, Organization $organization, Course $course, RetireCourse $retire): RedirectResponse
    {
        Gate::authorize('publish', [$course, $organization]);

        $retire->handle($this->actor($request), $organization, $course, $request->note());

        return $this->done($organization, $course, 'Course retired.');
    }

    /**
     * Show what a course lacks as an error on the form that asked, so the
     * dialog stays open with the list.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $move
     * @return TReturn
     */
    private function whenReady(Closure $move): mixed
    {
        try {
            return $move();
        } catch (CourseNotReady $notReady) {
            $report = PublicationCheck::toArray($notReady->report);

            throw ValidationException::withMessages([
                'course' => [__(CourseNotReady::MESSAGE), ...array_column($report['blockers'], 'message')],
            ]);
        }
    }

    /**
     * @param  array<string, string|int>  $replace
     */
    private function done(Organization $organization, Course $course, string $message, array $replace = []): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __($message, $replace)]);

        return to_route('organization.courses.show', ['organization' => $organization->slug, 'course' => $course->public_id]);
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();

        abort_if(! $actor instanceof User, 403);

        return $actor;
    }
}
