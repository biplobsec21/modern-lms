<?php

declare(strict_types=1);

/*
 * The saved states of a lesson (CRS-15; openspec: lesson-revisions, "A
 * revision is kept at every change", "What a revision holds", "Lessons that
 * existed before", "At most 50 revisions", "Images of a revision are kept",
 * "Revisions go with their lesson"; lesson-content, "Images no longer
 * used").
 */

use App\Actions\CourseOutline\DeleteLesson;
use App\Actions\CourseOutline\DeleteModule;
use App\Actions\CourseOutline\ReorderOutline;
use App\Actions\CourseOutline\RestoreLessonRevision;
use App\Actions\Courses\DeleteCourse;
use App\Domain\Courses\CourseNotEditable;
use App\Domain\Courses\RevisionIsCurrent;
use App\Domain\Editing\EditConflict;
use App\Enums\AuditAction;
use App\Enums\LessonType;
use App\Models\Lesson;
use App\Models\LessonRevision;
use App\Models\Organization;
use App\Models\User;
use App\Support\Courses\LessonRevisions;
use App\Support\Tenancy\FileRetention;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

require_once __DIR__.'/../CourseLifecycle/Support.php';

beforeEach(function () {
    Storage::fake('files');
    Carbon::setTestNow('2027-03-01 09:00:00');

    [
        'organization' => $this->organization, 'teacher' => $this->teacher,
        'colleague' => $this->colleague, 'manager' => $this->manager,
    ] = curriculumOrganization();

    $this->course = readyCourse($this->teacher, $this->organization, ['instructors' => [$this->colleague->public_id]]);
    $this->module = withinOrganization($this->organization, fn () => $this->course->modules()->firstOrFail());
    $this->lesson = lessonOf($this->course, 'Workshop rules');
});

afterEach(fn () => Carbon::setTestNow());

/**
 * The lesson's revisions, oldest first.
 *
 * @return Collection<int, LessonRevision>
 */
function revisionsOf(Lesson $lesson): Collection
{
    return withinOrganization($lesson->organization, fn () => LessonRevision::query()->where('lesson_id', $lesson->id)->orderBy('number')->get());
}

function restoreRevision(User $actor, Lesson $lesson, int $number, ?int $lockVersion = null): Lesson
{
    $revision = revisionsOf($lesson)->firstWhere('number', $number);

    return withinOrganization(test()->organization, fn () => app(RestoreLessonRevision::class)->handle(
        $actor, test()->organization, test()->course, $lesson, $revision, $lockVersion,
    ));
}

it('keeps revision 1 when a lesson is created and one more at every change', function () {
    Carbon::setTestNow('2027-03-02 10:00:00');
    editLesson($this->colleague, $this->course, 'Workshop rules', ['body' => 'Second text.', 'estimatedMinutes' => 20]);

    $revisions = revisionsOf($this->lesson);

    expect($revisions->map(fn (LessonRevision $r) => [$r->number, $r->saved_by, $r->created_at->toDateTimeString(), $r->restored_from])->all())->toBe([
        [1, $this->teacher->id, '2027-03-01 09:00:00', null],
        [2, $this->colleague->id, '2027-03-02 10:00:00', null],
    ])
        ->and(lessonOf($this->course, 'Workshop rules')->lock_version)->toBe(2);
});

it('keeps no revision for a save that changes nothing, or for a lesson that only moved', function () {
    editLesson($this->teacher, $this->course, 'Workshop rules', []);

    $second = addModule($this->teacher, $this->organization, $this->course, 'Practice');
    withinOrganization($this->organization, fn () => app(ReorderOutline::class)->handle($this->teacher, $this->organization, $this->course, [
        ['module' => $this->module->public_id, 'lessons' => []],
        ['module' => $second->public_id, 'lessons' => [$this->lesson->public_id]],
    ]));

    expect(revisionsOf($this->lesson))->toHaveCount(1)
        ->and(lessonOf($this->course, 'Workshop rules')->lock_version)->toBe(1);
});

it('holds the lesson as it was saved, and later saves do not change it', function () {
    editLesson($this->teacher, $this->course, 'Workshop rules', [
        'title' => 'Workshop rules', 'type' => LessonType::ExternalLink, 'url' => 'https://example.com/rules', 'estimatedMinutes' => 15,
        'objectives' => ['Name the rules'], 'body' => 'Read the rules.', 'instructorGuidance' => 'Walk the floor first.',
    ]);
    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => 'Third.']);
    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => 'Fourth.']);

    [$first, $second] = revisionsOf($this->lesson)->all();

    expect($first->only(['title', 'estimated_minutes', 'objectives', 'body', 'instructor_guidance', 'url']))->toBe([
        'title' => 'Workshop rules', 'estimated_minutes' => null, 'objectives' => null, 'body' => richText('Wear goggles.'),
        'instructor_guidance' => null, 'url' => null,
    ])
        ->and($first->type)->toBe(LessonType::Text)
        ->and($second->only(['estimated_minutes', 'objectives', 'body', 'instructor_guidance', 'url']))->toBe([
            'estimated_minutes' => 15, 'objectives' => ['Name the rules'], 'body' => richText('Read the rules.'),
            'instructor_guidance' => 'Walk the floor first.', 'url' => 'https://example.com/rules',
        ])
        ->and($second->type)->toBe(LessonType::ExternalLink);
});

it('keeps the 50 newest revisions and never reuses a number', function () {
    foreach (range(2, 51) as $save) {
        editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => "Save {$save}."]);
    }

    $numbers = revisionsOf($this->lesson)->pluck('number');

    expect($numbers->count())->toBe(LessonRevisions::KEPT)
        ->and($numbers->first())->toBe(2)
        ->and($numbers->last())->toBe(51)
        ->and(lessonOf($this->course, 'Workshop rules')->lock_version)->toBe(51);
});

it('gives a lesson that existed before a revision 1 with no author, in the migration', function () {
    // As the migration finds it: a lesson with an image and no revision.
    $file = lessonImageFile($this->organization, $this->teacher);
    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => body(paragraph('Old lesson.'), imagePart($file))]);
    DB::table('lesson_revision_images')->delete();
    DB::table('lesson_revisions')->delete();
    DB::table('lessons')->where('id', $this->lesson->id)->update(['lock_version' => 1]);

    (require database_path('migrations/2026_12_23_000800_create_lesson_revisions.php'))->backfill();

    $revision = revisionsOf($this->lesson)->sole();

    expect($revision->number)->toBe(1)
        ->and($revision->saved_by)->toBeNull()
        ->and($revision->title)->toBe('Workshop rules')
        ->and($revision->body['content'][0]['content'][0]['text'])->toBe('Old lesson.')
        ->and(DB::table('lesson_revision_images')->where('lesson_revision_id', $revision->id)->pluck('media_file_id')->all())->toBe([$file->id]);
});

it('keeps an image that a kept revision uses, and shows it again when that revision is restored', function () {
    $file = lessonImageFile($this->organization, $this->teacher, 'clean', ['created_at' => now()->subDays(3)]);
    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => body(paragraph('With a picture.'), imagePart($file))]);
    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => 'Picture removed.']);

    app(FileRetention::class)->run();

    expect(linkedImages($this->lesson))->toBe([])
        ->and(freshFile($file)?->attached_at)->not->toBeNull()
        ->and(Storage::disk('files')->exists($file->path))->toBeTrue();

    // The colleague did not upload it, and may still restore the revision that has it.
    restoreRevision($this->colleague, $this->lesson, 2);

    expect(linkedImages($this->lesson))->toBe([$file->public_id])
        ->and(lessonOf($this->course, 'Workshop rules')->body['content'][1]['attrs']['file'])->toBe($file->public_id);
});

it('restores a revision as a new, newest revision and keeps the ones in between', function () {
    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => 'Second.', 'estimatedMinutes' => 20]);
    foreach (['Third.', 'Fourth.', 'Fifth.'] as $text) {
        editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => $text]);
    }

    Carbon::setTestNow('2027-03-05 15:00:00');
    $lesson = restoreRevision($this->colleague, $this->lesson, 2, lockVersion: 5);

    $revisions = revisionsOf($this->lesson);

    expect($lesson->body)->toBe(richText('Second.'))
        ->and($lesson->estimated_minutes)->toBe(20)
        ->and($lesson->lock_version)->toBe(6)
        ->and($revisions->pluck('number')->all())->toBe([1, 2, 3, 4, 5, 6])
        ->and($revisions->last()->only(['restored_from', 'saved_by']))->toBe(['restored_from' => 2, 'saved_by' => $this->colleague->id])
        ->and($revisions->last()->body)->toBe(richText('Second.'));

    $entry = auditEntries($this->organization, AuditAction::LessonUpdated)->last();

    expect($entry->actor_id)->toBe($this->colleague->id)
        ->and($entry->metadata)->toBe(['course_code' => 'WLD-101', 'restored_from' => 2])
        ->and($entry->changes)->toBe(['estimated_minutes' => ['from' => null, 'to' => 20], 'body' => 'changed']);
});

it('refuses to restore what the lesson already holds', function () {
    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => 'Second.']);
    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => 'Wear goggles.']);

    // The newest revision, and an older one with the same content.
    expect(fn () => restoreRevision($this->teacher, $this->lesson, 3))->toThrow(RevisionIsCurrent::class)
        ->and(fn () => restoreRevision($this->teacher, $this->lesson, 1))->toThrow(RevisionIsCurrent::class);

    expect(revisionsOf($this->lesson))->toHaveCount(3);
});

it('refuses to restore with an out-of-date counter, and in a course that is not open for editing', function () {
    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => 'Second.']);

    expect(fn () => restoreRevision($this->teacher, $this->lesson, 1, lockVersion: 1))->toThrow(EditConflict::class);

    submitCourse($this->teacher, $this->course);

    expect(fn () => restoreRevision($this->teacher, $this->lesson, 1, lockVersion: 2))->toThrow(CourseNotEditable::class);

    expect(lessonOf($this->course, 'Workshop rules')->body)->toBe(richText('Second.'))
        ->and(revisionsOf($this->lesson))->toHaveCount(2);
});

it('deletes the revisions with their lesson and frees the images only they used', function (Closure $delete) {
    $file = lessonImageFile($this->organization, $this->teacher);
    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => body(imagePart($file))]);
    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => 'Picture removed.']);

    expect(freshFile($file)->attached_at)->not->toBeNull();

    withinOrganization($this->organization, fn () => $delete($this->lesson));

    expect(DB::table('lesson_revisions')->count())->toBe(0)
        ->and(DB::table('lesson_revision_images')->count())->toBe(0)
        ->and(freshFile($file)->attached_at)->toBeNull();
})->with([
    'lesson' => [fn (Lesson $lesson) => app(DeleteLesson::class)->handle(test()->teacher, test()->organization, test()->course, $lesson)],
    'module' => [fn () => app(DeleteModule::class)->handle(test()->teacher, test()->organization, test()->course, test()->module)],
    'course' => [fn () => app(DeleteCourse::class)->handle(test()->teacher, test()->organization, test()->course)],
]);

it('still holds a deleted lesson in the version it was published in', function () {
    $course = publishCourse($this->manager, $this->course);

    withinOrganization($this->organization, fn () => app(DeleteLesson::class)->handle($this->teacher, $this->organization, $course, $this->lesson));

    expect(DB::table('lesson_revisions')->count())->toBe(0)
        ->and(courseVersions($course)[0]->modules[0]->lessons->pluck('title')->all())->toBe(['Workshop rules']);
});

it('refuses a revision that points at a lesson of another organization, in the database', function () {
    $other = Organization::factory()->create();
    $row = [
        'public_id' => (string) Str::ulid(), 'organization_id' => $other->id, 'lesson_id' => $this->lesson->id, 'number' => 9,
        'title' => 'Probe', 'type' => 'text', 'created_at' => now(),
    ];

    expect(fn () => DB::table('lesson_revisions')->insert($row))->toThrow(QueryException::class)
        ->and(fn () => DB::table('lesson_revisions')->insert([...$row, 'organization_id' => $this->organization->id, 'number' => 1]))->toThrow(QueryException::class);
});
