<?php

declare(strict_types=1);

/*
 * Modules of a course (CRS-04; openspec: course-outline, "Modules",
 * "Deleting modules and lessons"; audit-log, "Course outline changes are
 * audited").
 */

use App\Actions\CourseOutline\DeleteModule;
use App\Actions\CourseOutline\UpdateModule;
use App\Domain\Courses\OutlineLimitExceeded;
use App\Enums\AuditAction;
use App\Models\CourseModule;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    ['organization' => $this->organization, 'teacher' => $this->teacher] = curriculumOrganization();

    $this->course = createCourse($this->teacher, $this->organization);
});

it('adds a module at the end', function () {
    addModule($this->teacher, $this->organization, $this->course, 'Basics');
    addModule($this->teacher, $this->organization, $this->course, 'Practice');
    $module = addModule($this->teacher, $this->organization, $this->course, '  Getting   started ', "  A first look.\n");

    expect(array_keys(outlineOf($this->organization, $this->course)))->toBe(['Basics', 'Practice', 'Getting started'])
        ->and($module->position)->toBe(3)
        ->and($module->summary)->toBe('A first look.');

    $entry = auditEntries($this->organization, AuditAction::CourseModuleCreated)->last();

    expect($entry->subject_label)->toBe('Getting started')
        ->and($entry->changes)->toBe(['title' => ['from' => null, 'to' => 'Getting started'], 'summary' => 'changed'])
        ->and($entry->metadata)->toBe(['course_code' => 'WLD-101']);
});

it('refuses a fifty-first module', function () {
    CourseModule::factory()->count(50)->create(['course_id' => $this->course->id]);

    expect(fn () => addModule($this->teacher, $this->organization, $this->course))->toThrow(OutlineLimitExceeded::class);

    expect(DB::table('course_modules')->count())->toBe(50);
});

it('updates a module and records nothing when nothing changes', function () {
    $module = addModule($this->teacher, $this->organization, $this->course, 'Basics');
    $update = fn (string $title, ?string $summary = null) => withinOrganization($this->organization, fn () => app(UpdateModule::class)->handle($this->teacher, $this->organization, $this->course, $module, $title, $summary));

    $update('Basics');

    expect(auditEntries($this->organization, AuditAction::CourseModuleUpdated))->toHaveCount(0);

    expect($update('Foundations', 'What comes first.')->title)->toBe('Foundations');

    expect(auditEntries($this->organization, AuditAction::CourseModuleUpdated)->sole()->changes)
        ->toBe(['title' => ['from' => 'Basics', 'to' => 'Foundations'], 'summary' => 'changed']);
});

it('deletes a module with its lessons and closes the gap', function () {
    $first = addModule($this->teacher, $this->organization, $this->course, 'First');
    $second = addModule($this->teacher, $this->organization, $this->course, 'Second');
    addModule($this->teacher, $this->organization, $this->course, 'Third');

    foreach (['One', 'Two', 'Three'] as $title) {
        addLesson($this->teacher, $this->organization, $this->course, $second, ['title' => $title]);
    }
    addLesson($this->teacher, $this->organization, $this->course, $first, ['title' => 'Kept']);

    withinOrganization($this->organization, fn () => app(DeleteModule::class)->handle($this->teacher, $this->organization, $this->course, $second));

    expect(outlineOf($this->organization, $this->course))->toBe(['First' => ['Kept'], 'Third' => []])
        ->and(outlinePositions($this->organization, $this->course)['modules'])->toBe([1, 2])
        ->and(DB::table('lessons')->count())->toBe(1);

    $entry = auditEntries($this->organization, AuditAction::CourseModuleDeleted)->sole();

    expect($entry->actor_id)->toBe($this->teacher->id)
        ->and($entry->subject_label)->toBe('Second')
        ->and($entry->metadata)->toBe(['course_code' => 'WLD-101', 'lessons' => 3]);
});

it('never touches a module of another course', function () {
    $other = createCourse($this->teacher, $this->organization, ['code' => 'WLD-102']);
    $foreign = addModule($this->teacher, $this->organization, $other, 'Theirs');

    expect(fn () => withinOrganization($this->organization, fn () => app(DeleteModule::class)->handle($this->teacher, $this->organization, $this->course, $foreign)))
        ->toThrow(ModelNotFoundException::class);

    expect(DB::table('course_modules')->count())->toBe(1);
});
