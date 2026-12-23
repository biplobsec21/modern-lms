<?php

declare(strict_types=1);

/*
 * Review of a course (CRS-08; openspec: course-lifecycle, "Submitting for
 * review", "Withdrawing a review", "Sending a course back", "Publication
 * checks"; audit-log, "Course lifecycle steps are audited").
 */

use App\Domain\Courses\CourseMoveNotAllowed;
use App\Domain\Courses\CourseNoteMissing;
use App\Domain\Courses\CourseNotReady;
use App\Domain\Courses\NothingToPublish;
use App\Domain\Courses\PublicationReport;
use App\Enums\AuditAction;
use App\Enums\CourseStatus;
use App\Enums\LessonType;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    Storage::fake('files');
    Carbon::setTestNow('2027-03-01 09:00:00');

    ['organization' => $this->organization, 'teacher' => $this->teacher, 'manager' => $this->manager] = curriculumOrganization();

    $this->course = readyCourse($this->teacher, $this->organization);
});

afterEach(fn () => Carbon::setTestNow());

it('puts a submitted draft in review with who asked, when and the note', function () {
    $course = submitCourse($this->teacher, $this->course, '  Please check   module 2 ');

    expect($course->status)->toBe(CourseStatus::Review)
        ->and($course->review_requested_by)->toBe($this->teacher->id)
        ->and($course->review_requested_at->toDateTimeString())->toBe('2027-03-01 09:00:00')
        ->and($course->review_note)->toBe('Please check module 2')
        ->and($course->lifecycle()->isOpenForEditing())->toBeFalse()
        ->and(courseHistory($course))->toBe([['submitted', 'draft', 'review', 'Please check module 2']]);

    $entry = auditEntries($this->organization, AuditAction::CourseSubmittedForReview)->sole();

    expect($entry->actor_id)->toBe($this->teacher->id)
        ->and($entry->subject_public_id)->toBe($course->public_id)
        ->and($entry->changes)->toBe(['status' => ['from' => 'draft', 'to' => 'review']])
        ->and($entry->reason)->toBe('Please check module 2');
});

it('keeps a published course published while its changes are in review', function () {
    $course = publishCourse($this->manager, $this->course);
    editLesson($this->teacher, $course, 'Workshop rules', ['body' => 'Wear goggles and gloves.']);

    $course = submitCourse($this->teacher, $course);

    expect($course->status)->toBe(CourseStatus::Published)
        ->and($course->review_requested_at)->not->toBeNull()
        ->and($course->lifecycle()->isOpenForEditing())->toBeFalse()
        // The version learners have is untouched.
        ->and(courseVersions($course))->toHaveCount(1)
        ->and(courseVersions($course)[0]->modules[0]->lessons[0]->body['content'][0]['content'][0]['text'])->toBe('Wear goggles.');
});

it('refuses a second submission while a review is open', function () {
    $course = submitCourse($this->teacher, $this->course);

    expect(fn () => submitCourse($this->teacher, $course))->toThrow(CourseMoveNotAllowed::class)
        ->and(courseHistory($course))->toHaveCount(1);
});

it('refuses to submit a published course that has not changed', function () {
    $course = publishCourse($this->manager, $this->course);

    expect(fn () => submitCourse($this->teacher, $course))
        ->toThrow(NothingToPublish::class, 'There is nothing to publish: the course has not changed since its latest version.');

    expect(freshCourse($course)->review_requested_at)->toBeNull();
});

it('refuses a course that is not ready, with the report, and changes nothing', function () {
    $course = createCourse($this->teacher, $this->organization, ['code' => 'EMPTY-1']);
    addModule($this->teacher, $this->organization, $course, 'Practice');

    try {
        submitCourse($this->teacher, $course);
        $this->fail('The submission was accepted.');
    } catch (CourseNotReady $notReady) {
        expect(array_column($notReady->report->blockers, 'code'))->toBe([
            PublicationReport::DESCRIPTION_MISSING, PublicationReport::OUTCOMES_MISSING, PublicationReport::MODULE_EMPTY,
        ])->and($notReady->report->blockers[2]['name'])->toBe('Practice');
    }

    expect(freshCourse($course)->status)->toBe(CourseStatus::Draft)
        ->and(courseHistory($course))->toBe([])
        ->and(auditEntries($this->organization, AuditAction::CourseSubmittedForReview))->toHaveCount(0);
});

it('names a text lesson without a body and a lesson whose image is not clean', function () {
    $module = withinOrganization($this->organization, fn () => $this->course->modules()->firstOrFail());
    addLesson($this->teacher, $this->organization, $this->course, $module, ['title' => 'Empty reading', 'type' => LessonType::Reading]);
    $pending = lessonImageFile($this->organization, $this->teacher, 'pending');
    addLesson($this->teacher, $this->organization, $this->course, $module, ['title' => 'With a picture', 'body' => body(imagePart($pending))]);

    try {
        submitCourse($this->teacher, $this->course);
        $this->fail('The submission was accepted.');
    } catch (CourseNotReady $notReady) {
        expect($notReady->report->blockers)->toBe([
            ['code' => PublicationReport::LESSON_BODY_MISSING, 'name' => 'Empty reading'],
            ['code' => PublicationReport::LESSON_IMAGE_NOT_CLEAN, 'name' => 'With a picture'],
        ]);
    }
});

it('blocks a course whose owner is no longer an active member', function () {
    DB::table('organization_memberships')->where('user_id', $this->teacher->id)->update(['status' => 'suspended']);

    try {
        submitCourse($this->manager, $this->course);
        $this->fail('The submission was accepted.');
    } catch (CourseNotReady $notReady) {
        expect(array_column($notReady->report->blockers, 'code'))->toBe([PublicationReport::OWNER_MISSING]);
    }
});

it('makes a withdrawn course a draft that can be edited again', function () {
    $course = withdrawCourse($this->teacher, submitCourse($this->teacher, $this->course, 'First try'));

    expect($course->status)->toBe(CourseStatus::Draft)
        ->and($course->review_requested_at)->toBeNull()
        ->and($course->review_requested_by)->toBeNull()
        ->and($course->review_note)->toBeNull()
        ->and($course->lifecycle()->isOpenForEditing())->toBeTrue()
        ->and(courseHistory($course))->toBe([['submitted', 'draft', 'review', 'First try'], ['withdrawn', 'review', 'draft', null]]);

    expect(auditEntries($this->organization, AuditAction::CourseReviewWithdrawn)->sole()->changes)->toBe(['status' => ['from' => 'review', 'to' => 'draft']]);
});

it('keeps the status of a published course whose review is withdrawn', function () {
    $course = publishCourse($this->manager, $this->course);
    editLesson($this->teacher, $course, 'Workshop rules', ['body' => 'Changed.']);

    $course = withdrawCourse($this->teacher, submitCourse($this->teacher, $course));

    expect($course->status)->toBe(CourseStatus::Published)
        ->and($course->lifecycle()->isOpenForEditing())->toBeTrue();
});

it('refuses to withdraw or send back when no review is open', function () {
    expect(fn () => withdrawCourse($this->teacher, $this->course))->toThrow(CourseMoveNotAllowed::class)
        ->and(fn () => sendCourseBack($this->manager, $this->course, 'Not yet'))->toThrow(CourseMoveNotAllowed::class)
        ->and(courseHistory($this->course))->toBe([]);
});

it('sends a course back with the note and opens it for editing', function () {
    $course = sendCourseBack($this->manager, submitCourse($this->teacher, $this->course), 'Add an assessment to module 3');

    expect($course->status)->toBe(CourseStatus::Draft)
        ->and($course->review_requested_at)->toBeNull()
        ->and($course->lifecycle()->isOpenForEditing())->toBeTrue()
        ->and(courseHistory($course)[1])->toBe(['sent_back', 'review', 'draft', 'Add an assessment to module 3']);

    $entry = auditEntries($this->organization, AuditAction::CourseSentBack)->sole();

    expect($entry->actor_id)->toBe($this->manager->id)
        ->and($entry->changes)->toBe(['status' => ['from' => 'review', 'to' => 'draft']])
        ->and($entry->reason)->toBe('Add an assessment to module 3');
});

it('refuses to send a course back without a note', function (?string $note) {
    $course = submitCourse($this->teacher, $this->course);

    expect(fn () => sendCourseBack($this->manager, $course, $note))->toThrow(CourseNoteMissing::class);

    expect(freshCourse($course)->status)->toBe(CourseStatus::Review)
        ->and(courseHistory($course))->toHaveCount(1)
        ->and(auditEntries($this->organization, AuditAction::CourseSentBack))->toHaveCount(0);
})->with([null, '', '   ']);
