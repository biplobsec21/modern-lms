<?php

declare(strict_types=1);

/*
 * What a program may be made of (CRS-03; openspec: programs, "Courses in a
 * program", "Sequencing and completion rules are stored").
 */

use App\Domain\Programs\InvalidProgramComposition;
use App\Domain\Programs\ProgramComposition;

/**
 * @return list<array{id: string, required: bool}>
 */
function programCourses(int $required, int $electives): array
{
    $courses = [];

    for ($i = 1; $i <= $required; $i++) {
        $courses[] = ['id' => "required-{$i}", 'required' => true];
    }

    for ($i = 1; $i <= $electives; $i++) {
        $courses[] = ['id' => "elective-{$i}", 'required' => false];
    }

    return $courses;
}

it('refuses a program with no course', function () {
    expect(fn () => ProgramComposition::assertValid([], 0))
        ->toThrow(InvalidProgramComposition::class, InvalidProgramComposition::NO_COURSES);
});

it('refuses the same course twice', function () {
    $courses = [['id' => 'a', 'required' => true], ['id' => 'a', 'required' => false]];

    expect(fn () => ProgramComposition::assertValid($courses, 0))
        ->toThrow(InvalidProgramComposition::class, InvalidProgramComposition::REPEATED_COURSE);
});

it('refuses a negative number of electives, and more than the program has', function (int $wanted) {
    expect(fn () => ProgramComposition::assertValid(programCourses(2, 2), $wanted))
        ->toThrow(function (InvalidProgramComposition $exception) use ($wanted) {
            expect($exception->field())->toBe('electives_required')
                ->and($exception->replacements())->toBe(['wanted' => $wanted, 'available' => 2]);
        });
})->with([-1, 3]);

it('refuses more than fifty courses', function () {
    expect(fn () => ProgramComposition::assertValid(programCourses(51, 0), 0))
        ->toThrow(InvalidProgramComposition::class, InvalidProgramComposition::TOO_MANY_COURSES);
});

it('accepts required courses alone, and electives up to the number it has', function (int $required, int $electives, int $wanted) {
    ProgramComposition::assertValid(programCourses($required, $electives), $wanted);

    expect(true)->toBeTrue();
})->with([
    'only required courses' => [3, 0, 0],
    'two of three electives' => [2, 3, 2],
    'every elective' => [1, 2, 2],
    'electives only' => [0, 2, 1],
]);

it('puts composition errors on the courses field', function () {
    expect(InvalidProgramComposition::noCourses()->field())->toBe('courses')
        ->and(InvalidProgramComposition::unknownCourse()->field())->toBe('courses');
});
