<?php

declare(strict_types=1);

use App\Actions\CourseLifecycle\ArchiveCourse;
use App\Actions\CourseLifecycle\PublishCourse;
use App\Actions\CourseLifecycle\RestoreCourse;
use App\Actions\CourseLifecycle\ResumeCourse;
use App\Actions\CourseLifecycle\RetireCourse;
use App\Actions\CourseLifecycle\ReturnCourseFromReview;
use App\Actions\CourseLifecycle\SubmitCourseForReview;
use App\Actions\CourseLifecycle\SuspendCourse;
use App\Actions\CourseLifecycle\WithdrawCourseReview;
use App\Actions\CourseOutline\UpdateLesson;
use App\Models\Course;
use App\Models\CourseEvent;
use App\Models\CourseVersion;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

require_once __DIR__.'/../LessonContent/Support.php';

/**
 * A course that passes the publication checks: a description, an outcome,
 * and the module "Basics" with the text lesson "Workshop rules".
 *
 * @param  array<string, mixed>  $overrides
 */
function readyCourse(User $owner, Organization $organization, array $overrides = []): Course
{
    $course = createCourse($owner, $organization, [
        'description' => 'Safe arc welding for beginners.',
        'outcomes' => [['id' => null, 'statement' => 'Strike and hold an arc']],
        ...$overrides,
    ]);

    $module = addModule($owner, $organization, $course, 'Basics');
    addLesson($owner, $organization, $course, $module, ['title' => 'Workshop rules', 'body' => 'Wear goggles.']);

    return $course;
}

/**
 * Run a lifecycle Action inside the course's organization and return the
 * course as it is afterwards.
 *
 * @param  class-string  $action
 */
function courseMove(string $action, User $actor, Course $course, mixed ...$arguments): Course
{
    withinOrganization($course->organization, fn () => app($action)->handle($actor, $course->organization, $course, ...$arguments));

    return freshCourse($course);
}

function freshCourse(Course $course): Course
{
    return withinOrganization($course->organization, fn () => Course::query()->findOrFail($course->id));
}

function submitCourse(User $actor, Course $course, ?string $note = null): Course
{
    return courseMove(SubmitCourseForReview::class, $actor, $course, $note);
}

function withdrawCourse(User $actor, Course $course): Course
{
    return courseMove(WithdrawCourseReview::class, $actor, $course);
}

function sendCourseBack(User $actor, Course $course, ?string $note): Course
{
    return courseMove(ReturnCourseFromReview::class, $actor, $course, $note);
}

function publishCourse(User $actor, Course $course, ?string $note = null): Course
{
    return courseMove(PublishCourse::class, $actor, $course, $note);
}

function suspendCourse(User $actor, Course $course, ?string $reason = 'Safety content under review'): Course
{
    return courseMove(SuspendCourse::class, $actor, $course, $reason);
}

function resumeCourse(User $actor, Course $course): Course
{
    return courseMove(ResumeCourse::class, $actor, $course);
}

function archiveCourse(User $actor, Course $course): Course
{
    return courseMove(ArchiveCourse::class, $actor, $course);
}

function restoreCourse(User $actor, Course $course): Course
{
    return courseMove(RestoreCourse::class, $actor, $course);
}

function retireCourse(User $actor, Course $course, ?string $reason = 'Replaced by WLD-102'): Course
{
    return courseMove(RetireCourse::class, $actor, $course, $reason);
}

/**
 * The course's history rows, oldest first, as [type, from, to, note].
 *
 * @return list<array{0: string, 1: string, 2: string, 3: string|null}>
 */
function courseHistory(Course $course): array
{
    return withinOrganization($course->organization, fn () => CourseEvent::query()
        ->where('course_id', $course->id)
        ->orderBy('id')
        ->get()
        ->map(fn (CourseEvent $event): array => [$event->type->value, $event->from_status->value, $event->to_status->value, $event->note])
        ->all());
}

/**
 * The course's versions, oldest first.
 *
 * @return Collection<int, CourseVersion>
 */
function courseVersions(Course $course): Collection
{
    return withinOrganization($course->organization, fn () => CourseVersion::query()
        ->where('course_id', $course->id)
        ->orderBy('number')
        ->with(['modules.lessons'])
        ->get());
}

function lessonOf(Course $course, string $title): Lesson
{
    return withinOrganization($course->organization, fn () => Lesson::query()->where('course_id', $course->id)->where('title', $title)->firstOrFail());
}

/**
 * Change a lesson of the course through its Action.
 *
 * @param  array<string, mixed>  $overrides
 */
function editLesson(User $actor, Course $course, string $title, array $overrides): Lesson
{
    $lesson = lessonOf($course, $title);

    return withinOrganization($course->organization, fn () => app(UpdateLesson::class)->handle(
        $actor, $course->organization, $course, $lesson, lessonData(['title' => $title, 'body' => $lesson->body, ...$overrides]),
    ));
}
