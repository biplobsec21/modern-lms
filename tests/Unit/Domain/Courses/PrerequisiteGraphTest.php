<?php

declare(strict_types=1);

/*
 * A course is never its own prerequisite, directly or through other courses
 * (CRS-02; openspec: courses, "Prerequisites").
 */

use App\Domain\Courses\CourseLimitExceeded;
use App\Domain\Courses\CourseRules;
use App\Domain\Courses\PrerequisiteGraph;

it('finds a course that requires itself', function () {
    expect((new PrerequisiteGraph([]))->wouldLoop(1, [1]))->toBeTrue();
});

it('finds a loop of two courses', function () {
    // 2 requires 1; now 1 would require 2.
    expect(PrerequisiteGraph::fromPairs([[2, 1]])->wouldLoop(1, [2]))->toBeTrue();
});

it('finds a loop through three courses', function () {
    // 3 requires 2, 2 requires 1; now 1 would require 3.
    expect(PrerequisiteGraph::fromPairs([[3, 2], [2, 1]])->wouldLoop(1, [3]))->toBeTrue();
});

it('accepts two paths to the same course', function () {
    // 4 requires 2 and 3, both of which require 1.
    $graph = PrerequisiteGraph::fromPairs([[2, 1], [3, 1]]);

    expect($graph->wouldLoop(4, [2, 3]))->toBeFalse();
});

it('accepts a set that drops the link which closed a loop', function () {
    // 1 requires 2, and 2 requires 3. Making 3 require 1 would loop, unless
    // 1 stops requiring 2 in the same save.
    $graph = PrerequisiteGraph::fromPairs([[1, 2], [2, 3]]);

    expect($graph->wouldLoop(3, [1]))->toBeTrue()
        ->and($graph->wouldLoop(1, []))->toBeFalse()
        ->and(PrerequisiteGraph::fromPairs([[2, 3]])->wouldLoop(3, [1]))->toBeFalse();
});

it('accepts a course with no prerequisites', function () {
    expect(PrerequisiteGraph::fromPairs([[2, 1]])->wouldLoop(1, []))->toBeFalse();
});

it('enforces the limits on a course\'s lists', function (array $counts, string $message) {
    expect(fn () => CourseRules::assertWithinLimits(...$counts))->toThrow(CourseLimitExceeded::class, $message);
})->with([
    'outcomes' => [[31, 0, 0, 0], 'A course can have at most :max outcomes.'],
    'tags' => [[0, 11, 0, 0], 'A course can have at most :max tags.'],
    'prerequisites' => [[0, 0, 21, 0], 'A course can have at most :max prerequisites.'],
    'instructors' => [[0, 0, 0, 31], 'A course can have at most :max instructors.'],
]);

it('accepts lists at their limits', function () {
    CourseRules::assertWithinLimits(30, 10, 20, 30);

    expect(true)->toBeTrue();
});
