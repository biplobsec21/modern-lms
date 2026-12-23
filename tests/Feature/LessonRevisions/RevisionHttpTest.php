<?php

declare(strict_types=1);

/*
 * Revisions over HTTP, and the course history's entries for changed details
 * (CRS-15; openspec: lesson-revisions, "Reading revisions", "Restoring a
 * revision"; course-lifecycle, "Publication history").
 */

use App\Enums\CourseEventType;
use App\Models\Lesson;
use App\Models\LessonRevision;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../CourseLifecycle/Support.php';

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('files');
    Carbon::setTestNow('2027-03-01 09:00:00');

    [
        'organization' => $this->organization, 'teacher' => $this->teacher, 'colleague' => $this->colleague,
        'manager' => $this->manager, 'assessor' => $this->assessor, 'learner' => $this->learner,
    ] = curriculumOrganization();

    $this->course = readyCourse($this->teacher, $this->organization);
    $this->lesson = lessonOf($this->course, 'Workshop rules');
    $this->image = lessonImageFile($this->organization, $this->teacher);

    Carbon::setTestNow('2027-03-02 10:00:00');
    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => body(paragraph('Second text.'), imagePart($this->image)), 'instructorGuidance' => 'Walk the floor first.']);
    Carbon::setTestNow('2027-03-03 11:00:00');
    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => 'Third text.']);
});

afterEach(fn () => Carbon::setTestNow());

function revisionNumbered(Lesson $lesson, int $number): LessonRevision
{
    return withinOrganization($lesson->organization, fn () => LessonRevision::query()->where('lesson_id', $lesson->id)->where('number', $number)->firstOrFail());
}

function revisionUrl(string $name, LessonRevision $revision, ?Lesson $lesson = null): string
{
    return route("organization.courses.lessons.revisions.{$name}", [
        'organization' => test()->organization, 'course' => test()->course, 'lesson' => $lesson ?? test()->lesson, 'revision' => $revision,
    ]);
}

function lessonPage(): string
{
    return route('organization.courses.lessons.show', ['organization' => test()->organization, 'course' => test()->course, 'lesson' => test()->lesson]);
}

it('lists a lesson\'s revisions, newest first, for the people who write the course', function () {
    $this->actingAs($this->teacher)
        ->get(lessonPage())
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('lesson.lockVersion', 3)
            ->where('lesson.lastChange', ['by' => 'Tara Teacher', 'at' => '2027-03-03T11:00:00+00:00'])
            ->has('lesson.revisions', 3)
            ->where('lesson.revisions.0', [
                'id' => revisionNumbered($this->lesson, 3)->public_id, 'number' => 3, 'savedBy' => 'Tara Teacher',
                'savedAt' => '2027-03-03T11:00:00+00:00', 'restoredFrom' => null, 'current' => true,
            ])
            ->where('lesson.revisions.2.number', 1)
            ->where('lesson.revisions.2.current', false));

    // A holder of "manage courses" writes every course.
    $this->actingAs($this->manager)->get(lessonPage())->assertInertia(fn (Assert $page) => $page->has('lesson.revisions', 3));
});

it('shows no revisions to someone who only views courses, and refuses them a revision page', function () {
    $this->actingAs($this->assessor)
        ->get(lessonPage())
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('lesson.revisions', null));

    $this->get(revisionUrl('show', revisionNumbered($this->lesson, 2)))->assertForbidden();
    $this->actingAs($this->learner)->get(revisionUrl('show', revisionNumbered($this->lesson, 2)))->assertForbidden();
    // A teacher who neither owns nor instructs the course does not write it.
    $this->actingAs($this->colleague)->get(revisionUrl('show', revisionNumbered($this->lesson, 2)))->assertForbidden();
});

it('opens an earlier revision as it was saved, read-only', function () {
    $revision = revisionNumbered($this->lesson, 2);

    $this->actingAs($this->teacher)
        ->get(revisionUrl('show', $revision))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('courses/lessons/revisions/show')
            ->where('course', ['id' => $this->course->public_id, 'code' => 'WLD-101', 'title' => 'Welding Basics'])
            ->where('revision', [
                'id' => $revision->public_id, 'number' => 2, 'savedBy' => 'Tara Teacher',
                'savedAt' => '2027-03-02T10:00:00+00:00', 'restoredFrom' => null, 'current' => false,
            ])
            ->where('lesson.id', $this->lesson->public_id)
            ->where('lesson.body.content.0.content.0.text', 'Second text.')
            ->where('lesson.instructorGuidance', 'Walk the floor first.')
            // Out of the lesson's body since, and still shown with the revision.
            ->where("lesson.images.{$this->image->public_id}.state", 'ready')
            // The counter of the lesson as it is now, which a restore sends back.
            ->where('lesson.lockVersion', 3)
            ->where('lesson.issues', null)
            ->where('can', ['restore' => true]));

    // The current revision offers no restore.
    $this->get(revisionUrl('show', revisionNumbered($this->lesson, 3)))
        ->assertInertia(fn (Assert $page) => $page->where('revision.current', true)->where('can', ['restore' => false]));
});

it('cleans a revision\'s body again on its way to the page', function () {
    $revision = revisionNumbered($this->lesson, 1);

    DB::table('lesson_revisions')->where('id', $revision->id)->update(['body' => json_encode(body(
        paragraph('Kept'),
        ['type' => 'script', 'content' => [paragraph('alert(1)')]],
    ))]);

    $this->actingAs($this->teacher)
        ->get(revisionUrl('show', $revision))
        ->assertInertia(fn (Assert $page) => $page->where('lesson.body', body(paragraph('Kept'))));
});

it('answers "not found" for a revision of another lesson', function () {
    $module = withinOrganization($this->organization, fn () => $this->course->modules()->firstOrFail());
    $other = addLesson($this->teacher, $this->organization, $this->course, $module, ['title' => 'Other lesson', 'body' => 'Other.']);

    $this->actingAs($this->teacher);

    $this->get(revisionUrl('show', revisionNumbered($other, 1)))->assertNotFound();
    $this->post(revisionUrl('restore', revisionNumbered($other, 1)), ['lock_version' => 3])->assertNotFound();
});

it('restores a revision and returns to the lesson', function () {
    Carbon::setTestNow('2027-03-04 12:00:00');

    $this->actingAs($this->teacher)
        ->post(revisionUrl('restore', revisionNumbered($this->lesson, 2)), ['lock_version' => 3])
        ->assertRedirect(lessonPage())
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Revision 2 restored.']);

    $lesson = lessonOf($this->course, 'Workshop rules');

    expect($lesson->lock_version)->toBe(4)
        ->and($lesson->body['content'][0]['content'][0]['text'])->toBe('Second text.')
        ->and(linkedImages($lesson))->toBe([$this->image->public_id]);

    $this->get(lessonPage())->assertInertia(fn (Assert $page) => $page
        ->has('lesson.revisions', 4)
        ->where('lesson.revisions.0.number', 4)
        ->where('lesson.revisions.0.restoredFrom', 2)
        ->where('lesson.revisions.0.current', true));
});

it('refuses a restore that should not happen', function () {
    $second = revisionNumbered($this->lesson, 2);
    $body = fn () => lessonOf($this->course, 'Workshop rules')->body;

    // Someone who only views; someone who does not write this course.
    $this->actingAs($this->assessor)->post(revisionUrl('restore', $second), ['lock_version' => 3])->assertForbidden();
    $this->actingAs($this->colleague)->post(revisionUrl('restore', $second), ['lock_version' => 3])->assertForbidden();

    $this->actingAs($this->teacher)->from(revisionUrl('show', $second));

    // Without the counter, and with an out-of-date one.
    $this->post(revisionUrl('restore', $second), [])->assertSessionHasErrors(['lock_version' => 'This form is out of date. Reload the page and try again.']);
    $this->post(revisionUrl('restore', $second), ['lock_version' => 2])
        ->assertSessionHasErrors(['lock_version' => 'Someone else changed this while you were editing. Nothing was saved.']);

    // The revision the lesson already holds.
    $this->post(revisionUrl('restore', revisionNumbered($this->lesson, 3)), ['lock_version' => 3])
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'The lesson already holds this revision. There is nothing to restore.']);

    // A course that is not open for editing.
    submitCourse($this->teacher, $this->course);
    $this->post(revisionUrl('restore', $second), ['lock_version' => 3])->assertForbidden();

    expect($body())->toBe(richText('Third text.'))
        ->and(lessonOf($this->course, 'Workshop rules')->lock_version)->toBe(3);
});

it('adds a change of the course\'s details to its history, with which parts changed and no values', function () {
    Carbon::setTestNow('2027-03-05 13:00:00');

    updateCourse($this->manager, $this->organization, $this->course, [
        'description' => 'Safe arc welding for beginners.', 'outcomes' => [['id' => null, 'statement' => 'Strike and hold an arc']],
        'owner' => $this->colleague->public_id, 'tags' => ['welding'],
    ]);

    $this->actingAs($this->manager)
        ->get(route('organization.courses.show', ['organization' => $this->organization, 'course' => $this->course]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('lifecycle.history', 1)
            ->where('lifecycle.history.0', [
                'type' => 'details_changed', 'label' => 'Details changed', 'by' => 'Mina Manager', 'at' => '2027-03-05T13:00:00+00:00',
                'note' => null, 'version' => null, 'changed' => ['Owner', 'Tags'],
            ]));

    $row = DB::table('course_events')->where('course_id', $this->course->id)->sole();

    expect(json_decode((string) $row->changed, true))->toBe(['owner', 'tags'])
        ->and($row->from_status)->toBe('draft')
        ->and($row->to_status)->toBe('draft')
        ->and(json_encode($row))->not->toContain('Colin')
        ->and(json_encode($row))->not->toContain('welding');
});

it('adds nothing to the history when the details are saved without a change', function () {
    updateCourse($this->manager, $this->organization, $this->course, [
        'description' => 'Safe arc welding for beginners.', 'outcomes' => [['id' => null, 'statement' => 'Strike and hold an arc']],
    ]);

    expect(DB::table('course_events')->where('course_id', $this->course->id)->count())->toBe(0);
});

it('has a label in both languages for every part of the details', function (string $locale) {
    $lines = json_decode((string) file_get_contents(base_path("lang/{$locale}.json")), true);

    foreach ([...CourseEventType::detailLabels(), 'Details changed'] as $label) {
        expect($lines)->toHaveKey($label);
    }
})->with(['en', 'bn']);
