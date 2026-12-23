<?php

declare(strict_types=1);

/*
 * Suspending, archiving and retiring (CRS-01, CRS-08, IMP-06, IMP-07;
 * openspec: course-lifecycle, "Suspending and resuming", "Archiving and
 * restoring", "Retiring", "Open for editing"; courses, "Deleting courses",
 * "Editing courses"; course-outline, "Editing the outline").
 */

use App\Actions\CourseOutline\CreateModule;
use App\Actions\CourseOutline\DeleteLesson;
use App\Actions\CourseOutline\DeleteModule;
use App\Actions\CourseOutline\ReorderOutline;
use App\Actions\CourseOutline\UpdateModule;
use App\Actions\Courses\DeleteCourse;
use App\Domain\Courses\CourseMoveNotAllowed;
use App\Domain\Courses\CourseNotDeletable;
use App\Domain\Courses\CourseNotEditable;
use App\Domain\Courses\CourseNoteMissing;
use App\Enums\AuditAction;
use App\Enums\CourseStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    Storage::fake('files');

    [
        'organization' => $this->organization, 'owner' => $this->owner,
        'teacher' => $this->teacher, 'manager' => $this->manager,
    ] = curriculumOrganization();

    $this->course = readyCourse($this->teacher, $this->organization);
});

it('suspends a published course with a reason and resumes it', function () {
    $course = suspendCourse($this->manager, publishCourse($this->manager, $this->course), 'Safety content under review');

    expect($course->status)->toBe(CourseStatus::Suspended)
        ->and($course->lifecycle()->isOpenForEditing())->toBeTrue()
        ->and(courseVersions($course))->toHaveCount(1)
        ->and(courseHistory($course)[1])->toBe(['suspended', 'published', 'suspended', 'Safety content under review']);

    $entry = auditEntries($this->organization, AuditAction::CourseSuspended)->sole();

    expect($entry->actor_id)->toBe($this->manager->id)
        ->and($entry->changes)->toBe(['status' => ['from' => 'published', 'to' => 'suspended']])
        ->and($entry->reason)->toBe('Safety content under review');

    $course = resumeCourse($this->manager, $course);

    expect($course->status)->toBe(CourseStatus::Published)
        ->and(courseHistory($course)[2])->toBe(['resumed', 'suspended', 'published', null])
        ->and(auditEntries($this->organization, AuditAction::CourseResumed)->sole()->changes)->toBe(['status' => ['from' => 'suspended', 'to' => 'published']]);
});

it('refuses to suspend or retire without a reason', function (?string $reason) {
    $course = publishCourse($this->manager, $this->course);

    expect(fn () => suspendCourse($this->manager, $course, $reason))->toThrow(CourseNoteMissing::class)
        ->and(fn () => retireCourse($this->manager, $course, $reason))->toThrow(CourseNoteMissing::class);

    expect(freshCourse($course)->status)->toBe(CourseStatus::Published)
        ->and(courseHistory($course))->toHaveCount(1);
})->with([null, '  ']);

it('refuses to suspend a draft', function () {
    expect(fn () => suspendCourse($this->manager, $this->course))->toThrow(CourseMoveNotAllowed::class)
        ->and(freshCourse($this->course)->status)->toBe(CourseStatus::Draft);
});

it('restores an archived course that has a version as suspended, with its versions', function () {
    $course = archiveCourse($this->manager, publishCourse($this->manager, $this->course));

    expect($course->status)->toBe(CourseStatus::Archived)
        ->and($course->lifecycle()->isOpenForEditing())->toBeFalse();

    $course = restoreCourse($this->manager, $course);

    expect($course->status)->toBe(CourseStatus::Suspended)
        ->and(courseVersions($course))->toHaveCount(1)
        ->and(courseHistory($course))->toBe([
            ['published', 'draft', 'published', null], ['archived', 'published', 'archived', null], ['restored', 'archived', 'suspended', null],
        ])
        ->and(auditEntries($this->organization, AuditAction::CourseArchived))->toHaveCount(1)
        ->and(auditEntries($this->organization, AuditAction::CourseRestored)->sole()->changes)->toBe(['status' => ['from' => 'archived', 'to' => 'suspended']]);
});

it('restores an archived course that was never published as a draft', function () {
    expect(restoreCourse($this->manager, archiveCourse($this->manager, $this->course))->status)->toBe(CourseStatus::Draft);
});

it('refuses to archive a course that has an open review', function () {
    $course = submitCourse($this->teacher, $this->course);

    expect(fn () => archiveCourse($this->manager, $course))->toThrow(CourseMoveNotAllowed::class)
        ->and(freshCourse($course)->status)->toBe(CourseStatus::Review);
});

it('retires a course for good and keeps its versions', function () {
    $course = retireCourse($this->owner, suspendCourse($this->manager, publishCourse($this->manager, $this->course)), 'Replaced by WLD-102');

    expect($course->status)->toBe(CourseStatus::Retired)
        ->and($course->lifecycle()->moves())->toBe([])
        ->and(courseVersions($course))->toHaveCount(1)
        ->and(courseHistory($course)[2])->toBe(['retired', 'suspended', 'retired', 'Replaced by WLD-102'])
        ->and(auditEntries($this->organization, AuditAction::CourseRetired)->sole()->reason)->toBe('Replaced by WLD-102');

    expect(fn () => resumeCourse($this->manager, $course))->toThrow(CourseMoveNotAllowed::class)
        ->and(fn () => restoreCourse($this->manager, $course))->toThrow(CourseMoveNotAllowed::class);
});

it('refuses to retire a course that has no version', function () {
    expect(fn () => retireCourse($this->manager, $this->course))->toThrow(CourseMoveNotAllowed::class)
        ->and(fn () => retireCourse($this->manager, archiveCourse($this->manager, $this->course)))->toThrow(CourseMoveNotAllowed::class);
});

it('refuses every change to a course that is not open for editing', function (Closure $close) {
    $module = withinOrganization($this->organization, fn () => $this->course->modules()->firstOrFail());
    $lesson = lessonOf($this->course, 'Workshop rules');
    $course = $close($this->course);
    $before = [DB::table('courses')->get()->all(), DB::table('course_modules')->get()->all(), DB::table('lessons')->get()->all()];

    $changes = [
        'details' => fn () => updateCourse($this->manager, $this->organization, $course, ['title' => 'Changed']),
        'new module' => fn () => app(CreateModule::class)->handle($this->manager, $this->organization, $course, 'New', null),
        'module' => fn () => app(UpdateModule::class)->handle($this->manager, $this->organization, $course, $module, 'Renamed', null),
        'module deleted' => fn () => app(DeleteModule::class)->handle($this->manager, $this->organization, $course, $module),
        'new lesson' => fn () => addLesson($this->manager, $this->organization, $course, $module, ['title' => 'New']),
        'lesson' => fn () => editLesson($this->manager, $course, 'Workshop rules', ['body' => 'Changed.']),
        'lesson deleted' => fn () => app(DeleteLesson::class)->handle($this->manager, $this->organization, $course, $lesson),
        'order' => fn () => app(ReorderOutline::class)->handle($this->manager, $this->organization, $course, [['module' => $module->public_id, 'lessons' => [$lesson->public_id]]]),
    ];

    foreach ($changes as $name => $change) {
        expect(fn () => withinOrganization($this->organization, $change))->toThrow(CourseNotEditable::class, null, "{$name} was not refused");
    }

    expect([DB::table('courses')->get()->all(), DB::table('course_modules')->get()->all(), DB::table('lessons')->get()->all()])->toEqual($before);
})->with([
    'in review' => [fn ($course) => submitCourse(test()->teacher, $course)],
    'published with changes in review' => [function ($course) {
        $course = publishCourse(test()->manager, $course);
        editLesson(test()->teacher, $course, 'Workshop rules', ['body' => 'Changed for review.']);

        return submitCourse(test()->teacher, $course);
    }],
    'archived' => [fn ($course) => archiveCourse(test()->manager, $course)],
    'retired' => [fn ($course) => retireCourse(test()->manager, publishCourse(test()->manager, $course))],
]);

it('saves a change to a published course in the working copy and leaves the version alone', function () {
    $course = publishCourse($this->manager, $this->course);

    editLesson($this->teacher, $course, 'Workshop rules', ['body' => 'New text.']);
    updateCourse($this->teacher, $this->organization, $course, ['description' => 'A new description.', 'outcomes' => [['id' => null, 'statement' => 'Strike and hold an arc']]]);

    $version = courseVersions($course)[0];

    expect(lessonOf($course, 'Workshop rules')->body)->toBe(richText('New text.'))
        ->and(freshCourse($course)->description)->toBe('A new description.')
        ->and($version->modules[0]->lessons[0]->body)->toBe(richText('Wear goggles.'))
        ->and($version->description)->toBe('Safe arc welding for beginners.');
});

it('refuses to delete a course that has a version', function (Closure $state) {
    $course = $state(publishCourse($this->manager, $this->course));

    expect(fn () => withinOrganization($this->organization, fn () => app(DeleteCourse::class)->handle($this->manager, $this->organization, $course)))
        ->toThrow(CourseNotDeletable::class, 'A course that has been published cannot be deleted. Archive or retire it instead.');

    expect(DB::table('courses')->where('id', $course->id)->exists())->toBeTrue()
        ->and(courseVersions($course))->toHaveCount(1);
})->with([
    'published' => [fn ($course) => $course],
    'suspended' => [fn ($course) => suspendCourse(test()->manager, $course)],
    'archived' => [fn ($course) => archiveCourse(test()->manager, $course)],
    'retired' => [fn ($course) => retireCourse(test()->manager, $course)],
]);

it('refuses to delete a never-published course while it is in review', function () {
    $course = submitCourse($this->teacher, $this->course);

    expect(fn () => withinOrganization($this->organization, fn () => app(DeleteCourse::class)->handle($this->teacher, $this->organization, $course)))
        ->toThrow(CourseNotDeletable::class, 'This course is in review. Withdraw or decide the review before deleting it.');

    expect(DB::table('courses')->where('id', $course->id)->exists())->toBeTrue();
});

it('deletes a never-published course, its history included, as a draft or archived', function (Closure $state) {
    // A history to take along: submitted, withdrawn, perhaps archived.
    $course = $state(withdrawCourse($this->teacher, submitCourse($this->teacher, $this->course)));

    withinOrganization($this->organization, fn () => app(DeleteCourse::class)->handle($this->manager, $this->organization, $course));

    expect(DB::table('courses')->where('id', $course->id)->exists())->toBeFalse()
        ->and(DB::table('course_events')->count())->toBe(0)
        ->and(DB::table('lessons')->count())->toBe(0);
})->with([
    'draft' => [fn ($course) => $course],
    'archived' => [fn ($course) => archiveCourse(test()->manager, $course)],
]);
