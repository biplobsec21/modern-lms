<?php

declare(strict_types=1);

/*
 * Creating, editing and deleting programs (CRS-03; openspec: programs;
 * audit-log, "Curriculum changes are audited").
 */

use App\Actions\Courses\DeleteCourse;
use App\Actions\Programs\DeleteProgram;
use App\Domain\Courses\CourseInUse;
use App\Domain\Programs\IneligibleProgramOwner;
use App\Domain\Programs\InvalidProgramComposition;
use App\Domain\Programs\ProgramCodeTaken;
use App\Enums\AuditAction;
use App\Enums\ProgramSequencing;
use App\Enums\ProgramStatus;
use App\Models\Course;
use App\Models\Program;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    ['organization' => $this->organization, 'manager' => $this->manager, 'teacher' => $this->teacher] = curriculumOrganization();

    $this->basics = createCourse($this->teacher, $this->organization);
    $this->advanced = createCourse($this->teacher, $this->organization, ['title' => 'Advanced Welding', 'code' => 'WLD-201']);
    $this->safety = createCourse($this->teacher, $this->organization, ['title' => 'Site Safety', 'code' => 'SAF-100']);
    $this->courses = programCourseList([[$this->basics, true], [$this->advanced, true]]);
});

it('saves a draft with its outcomes in order and the manager as owner', function () {
    $program = createProgram($this->manager, $this->organization, [
        'courses' => $this->courses,
        'outcomes' => [['id' => null, 'statement' => 'Weld to standard'], ['id' => null, 'statement' => 'Work safely']],
    ]);

    expect($program->status)->toBe(ProgramStatus::Draft)
        ->and($program->sequencing)->toBe(ProgramSequencing::AnyOrder)
        ->and($program->owner_id)->toBe($this->manager->id)
        ->and(withinOrganization($this->organization, fn () => $program->outcomes()->pluck('statement')->all()))->toBe(['Weld to standard', 'Work safely'])
        ->and(programCourseCodes($this->organization, $program))->toBe(['WLD-101' => true, 'WLD-201' => true]);

    $entry = auditEntries($this->organization, AuditAction::ProgramCreated)->sole();

    expect($entry->subject_label)->toBe('CW-1 Certificate in Welding')
        ->and($entry->changes['program_code'])->toBe(['from' => null, 'to' => 'CW-1'])
        ->and($entry->changes['courses'])->toBe(['added' => ['WLD-101', 'WLD-201']])
        ->and($entry->changes['outcomes'])->toBe('changed')
        // No description was entered, and the order is the list of courses.
        ->and($entry->changes)->not->toHaveKeys(['description', 'course_order']);
});

it('refuses a code another program uses, and accepts the code of a course', function () {
    createProgram($this->manager, $this->organization, ['courses' => $this->courses]);

    expect(fn () => createProgram($this->manager, $this->organization, ['title' => 'Again', 'code' => ' cw-1 ', 'courses' => $this->courses]))
        ->toThrow(ProgramCodeTaken::class);

    expect(createProgram($this->manager, $this->organization, ['title' => 'Same as a course', 'code' => 'WLD-101', 'courses' => $this->courses])->code)->toBe('WLD-101');
});

it('refuses a program without courses, a repeated course and a course of another organization', function () {
    ['organization' => $other, 'teacher' => $outsider] = curriculumOrganization('Elsewhere Institute');
    $foreign = createCourse($outsider, $other);

    expect(fn () => createProgram($this->manager, $this->organization, ['courses' => []]))
        ->toThrow(InvalidProgramComposition::class, InvalidProgramComposition::NO_COURSES);
    expect(fn () => createProgram($this->manager, $this->organization, ['courses' => programCourseList([[$this->basics, true], [$this->basics, false]])]))
        ->toThrow(InvalidProgramComposition::class, InvalidProgramComposition::REPEATED_COURSE);
    expect(fn () => createProgram($this->manager, $this->organization, ['courses' => programCourseList([[$this->basics, true], [$foreign, true]])]))
        ->toThrow(InvalidProgramComposition::class, InvalidProgramComposition::UNKNOWN_COURSE);

    expect(withinOrganization($this->organization, fn () => Program::query()->count()))->toBe(0);
});

it('keeps the order it is given, and follows a reorder', function () {
    $program = createProgram($this->manager, $this->organization, ['courses' => $this->courses]);

    updateProgram($this->manager, $this->organization, $program, ['courses' => programCourseList([[$this->advanced, true], [$this->basics, true]])]);

    expect(array_keys(programCourseCodes($this->organization, $program)))->toBe(['WLD-201', 'WLD-101']);

    // Only the order changed: recorded as such, without a list of courses.
    expect(auditEntries($this->organization, AuditAction::ProgramUpdated)->sole()->changes)->toBe(['course_order' => 'changed']);
});

it('stores how the program is taken and how many electives complete it', function () {
    $program = createProgram($this->manager, $this->organization, [
        'sequencing' => 'in_order', 'electivesRequired' => 1,
        'courses' => programCourseList([[$this->basics, true], [$this->advanced, false], [$this->safety, false]]),
    ]);

    expect($program->sequencing)->toBe(ProgramSequencing::InOrder)
        ->and($program->electives_required)->toBe(1)
        ->and(programCourseCodes($this->organization, $program))->toBe(['WLD-101' => true, 'WLD-201' => false, 'SAF-100' => false]);
});

it('refuses more electives than the program has', function () {
    expect(fn () => createProgram($this->manager, $this->organization, [
        'electivesRequired' => 2, 'courses' => programCourseList([[$this->basics, true], [$this->advanced, false]]),
    ]))->toThrow(InvalidProgramComposition::class, InvalidProgramComposition::ELECTIVES);
});

it('refuses an owner who cannot manage programs', function () {
    expect(fn () => createProgram($this->teacher, $this->organization, ['courses' => $this->courses]))
        ->toThrow(IneligibleProgramOwner::class);
    expect(fn () => createProgram($this->manager, $this->organization, ['courses' => $this->courses, 'owner' => $this->teacher->public_id]))
        ->toThrow(IneligibleProgramOwner::class);
});

it('records the course added and the course made elective', function () {
    $program = createProgram($this->manager, $this->organization, ['courses' => $this->courses]);

    updateProgram($this->manager, $this->organization, $program, [
        'courses' => programCourseList([[$this->basics, true], [$this->advanced, false], [$this->safety, true]]),
    ]);

    $entry = auditEntries($this->organization, AuditAction::ProgramUpdated)->sole();

    expect($entry->actor_id)->toBe($this->manager->id)
        ->and($entry->subject_public_id)->toBe($program->public_id)
        ->and($entry->changes['courses'])->toBe(['added' => ['SAF-100']])
        ->and($entry->changes['required_courses'])->toBe(['added' => ['SAF-100'], 'removed' => ['WLD-201']]);
});

it('records nothing for a save that changes nothing', function () {
    $program = createProgram($this->manager, $this->organization, ['courses' => $this->courses]);

    updateProgram($this->manager, $this->organization, $program, ['courses' => $this->courses]);

    expect(auditEntries($this->organization, AuditAction::ProgramUpdated))->toHaveCount(0);
});

it('deletes a program and leaves its courses', function () {
    $program = createProgram($this->manager, $this->organization, ['courses' => $this->courses, 'outcomes' => [['id' => null, 'statement' => 'One']]]);

    withinOrganization($this->organization, fn () => app(DeleteProgram::class)->handle($this->manager, $this->organization, $program));

    expect(DB::table('programs')->count())->toBe(0)
        ->and(DB::table('program_courses')->count())->toBe(0)
        ->and(DB::table('program_outcomes')->count())->toBe(0)
        ->and(withinOrganization($this->organization, fn () => Course::query()->count()))->toBe(3)
        ->and(auditEntries($this->organization, AuditAction::ProgramDeleted)->sole()->subject_label)->toBe('CW-1 Certificate in Welding');
});

it('keeps a course that a real program contains from being deleted', function () {
    createProgram($this->manager, $this->organization, ['courses' => $this->courses]);

    expect(fn () => withinOrganization($this->organization, fn () => app(DeleteCourse::class)->handle($this->teacher, $this->organization, $this->basics)))
        ->toThrow(function (CourseInUse $exception) {
            expect($exception->replacements())->toBe(['programs' => 'Certificate in Welding']);
        });
});
