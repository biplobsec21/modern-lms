<?php

declare(strict_types=1);

/*
 * Edit conflicts in the Actions (openspec: edit-conflicts, "A change
 * counter on editable records", "A save based on an out-of-date copy is
 * refused", "Conflicts never weaken other checks").
 */

use App\Actions\CourseOutline\UpdateModule;
use App\Domain\Courses\CourseNotEditable;
use App\Domain\Editing\EditConflict;
use App\Enums\AuditAction;
use App\Models\CourseModule;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/../CourseLifecycle/Support.php';

beforeEach(function () {
    Storage::fake('files');

    [
        'organization' => $this->organization, 'teacher' => $this->teacher,
        'colleague' => $this->colleague, 'manager' => $this->manager,
    ] = curriculumOrganization();

    $this->course = readyCourse($this->teacher, $this->organization, ['instructors' => [$this->colleague->public_id]]);
    $this->module = withinOrganization($this->organization, fn () => $this->course->modules()->firstOrFail());
});

function renameModule(User $actor, CourseModule $module, string $title, ?int $lockVersion = null): CourseModule
{
    return withinOrganization(test()->organization, fn () => app(UpdateModule::class)->handle(
        $actor, test()->organization, test()->course, $module, $title, null, $lockVersion,
    ));
}

function counterOf(string $table, int $id): int
{
    return (int) DB::table($table)->where('id', $id)->value('lock_version');
}

it('starts every record at change 1', function () {
    expect(counterOf('courses', $this->course->id))->toBe(1)
        ->and(counterOf('course_modules', $this->module->id))->toBe(1)
        ->and(counterOf('lessons', lessonOf($this->course, 'Workshop rules')->id))->toBe(1);
});

it('counts one more with every save that changes the record, and none for a save that changes nothing', function () {
    $lesson = lessonOf($this->course, 'Workshop rules');

    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => 'Changed once.']);
    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => 'Changed twice.']);
    expect(counterOf('lessons', $lesson->id))->toBe(3);

    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => 'Changed twice.']);
    expect(counterOf('lessons', $lesson->id))->toBe(3);

    renameModule($this->teacher, $this->module, 'Basics');
    expect(counterOf('course_modules', $this->module->id))->toBe(1);
    renameModule($this->teacher, $this->module, 'Introduction');
    expect(counterOf('course_modules', $this->module->id))->toBe(2);

    $same = ['description' => 'Safe arc welding for beginners.', 'outcomes' => [['id' => null, 'statement' => 'Strike and hold an arc']], 'instructors' => [$this->colleague->public_id]];
    updateCourse($this->manager, $this->organization, $this->course, $same);
    expect(counterOf('courses', $this->course->id))->toBe(1);
    // A change to a list counts, although the course row itself is the same.
    updateCourse($this->manager, $this->organization, $this->course, [...$same, 'tags' => ['welding']]);
    expect(counterOf('courses', $this->course->id))->toBe(2);
});

it('refuses the second of two people who edited the same lesson, and keeps the first one\'s change', function () {
    // Both loaded the lesson at change 1.
    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => 'The teacher was first.', 'lockVersion' => 1]);

    expect(fn () => editLesson($this->colleague, $this->course, 'Workshop rules', ['body' => 'The colleague was second.', 'lockVersion' => 1]))
        ->toThrow(EditConflict::class, 'Someone else changed this while you were editing. Nothing was saved.');

    expect(lessonOf($this->course, 'Workshop rules')->body)->toBe(richText('The teacher was first.'))
        ->and(counterOf('lessons', lessonOf($this->course, 'Workshop rules')->id))->toBe(2)
        ->and(auditEntries($this->organization, AuditAction::LessonUpdated))->toHaveCount(1);

    // With the counter the colleague was just told about, the same save goes through.
    editLesson($this->colleague, $this->course, 'Workshop rules', ['body' => 'The colleague was second.', 'lockVersion' => 2]);

    expect(lessonOf($this->course, 'Workshop rules')->body)->toBe(richText('The colleague was second.'));
});

it('refuses the second of two people who renamed the same module', function () {
    renameModule($this->teacher, $this->module, 'Basics first', 1);

    expect(fn () => renameModule($this->colleague, $this->module, 'Introduction', 1))->toThrow(EditConflict::class);

    expect(DB::table('course_modules')->where('id', $this->module->id)->value('title'))->toBe('Basics first')
        ->and(auditEntries($this->organization, AuditAction::CourseModuleUpdated))->toHaveCount(1);
});

it('refuses the second of two people who edited the same course details', function () {
    $details = ['description' => 'Safe arc welding for beginners.', 'outcomes' => [['id' => null, 'statement' => 'Strike and hold an arc']], 'instructors' => [$this->colleague->public_id]];

    updateCourse($this->manager, $this->organization, $this->course, [...$details, 'title' => 'First manager', 'lockVersion' => 1]);

    expect(fn () => updateCourse($this->teacher, $this->organization, $this->course, [...$details, 'title' => 'Second person', 'lockVersion' => 1]))
        ->toThrow(EditConflict::class);

    expect(freshCourse($this->course)->title)->toBe('First manager')
        ->and(auditEntries($this->organization, AuditAction::CourseUpdated))->toHaveCount(1);
});

it('refuses a counter that is ahead as well as one that is behind', function () {
    expect(fn () => editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => 'x', 'lockVersion' => 7]))->toThrow(EditConflict::class);
});

it('checks nothing for code that sends no counter', function () {
    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => 'One.']);
    editLesson($this->colleague, $this->course, 'Workshop rules', ['body' => 'Two.']);

    expect(lessonOf($this->course, 'Workshop rules')->body)->toBe(richText('Two.'));
});

it('refuses a course that is not open for editing whatever counter is sent', function () {
    submitCourse($this->teacher, $this->course);

    expect(fn () => editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => 'x', 'lockVersion' => 1]))->toThrow(CourseNotEditable::class)
        // An out-of-date counter does not turn the refusal into a conflict.
        ->and(fn () => editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => 'x', 'lockVersion' => 9]))->toThrow(CourseNotEditable::class)
        ->and(fn () => renameModule($this->teacher, $this->module, 'x', 9))->toThrow(CourseNotEditable::class);
});
