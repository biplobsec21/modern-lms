<?php

declare(strict_types=1);

/*
 * The moves of a course (CRS-01, CRS-08; openspec: course-lifecycle, every
 * requirement that names a move, "Open for editing"; courses, "Deleting
 * courses"). Every status is tried with every move.
 */

use App\Domain\Courses\CourseLifecycle;
use App\Domain\Courses\CourseMoveNotAllowed;
use App\Domain\Courses\CourseNotDeletable;
use App\Domain\Courses\CourseNotEditable;
use App\Enums\CourseMove;
use App\Enums\CourseStatus;

/**
 * The states a course can really be in: [status, review open, has a version].
 * "In review" is a never-published course with an open review; an archived
 * or retired course has no open review.
 *
 * @return array<string, array{0: CourseStatus, 1: bool, 2: bool}>
 */
function lifecycleStates(): array
{
    return [
        'draft' => [CourseStatus::Draft, false, false],
        'in review' => [CourseStatus::Review, true, false],
        'published' => [CourseStatus::Published, false, true],
        'published, changes in review' => [CourseStatus::Published, true, true],
        'suspended' => [CourseStatus::Suspended, false, true],
        'suspended, changes in review' => [CourseStatus::Suspended, true, true],
        'archived, never published' => [CourseStatus::Archived, false, false],
        'archived, has a version' => [CourseStatus::Archived, false, true],
        'retired' => [CourseStatus::Retired, false, true],
    ];
}

/** What each move leads to from each state; a move that is missing is refused. */
const LIFECYCLE_MOVES = [
    'draft' => ['submitted' => 'review', 'published' => 'published', 'archived' => 'archived'],
    'in review' => ['withdrawn' => 'draft', 'sent_back' => 'draft', 'published' => 'published'],
    'published' => ['submitted' => 'published', 'published' => 'published', 'suspended' => 'suspended', 'archived' => 'archived', 'retired' => 'retired'],
    'published, changes in review' => ['withdrawn' => 'published', 'sent_back' => 'published', 'published' => 'published', 'suspended' => 'suspended'],
    'suspended' => ['submitted' => 'suspended', 'published' => 'suspended', 'resumed' => 'published', 'archived' => 'archived', 'retired' => 'retired'],
    'suspended, changes in review' => ['withdrawn' => 'suspended', 'sent_back' => 'suspended', 'published' => 'suspended', 'resumed' => 'published'],
    'archived, never published' => ['restored' => 'draft'],
    'archived, has a version' => ['restored' => 'suspended', 'retired' => 'retired'],
    'retired' => [],
];

it('leads each move to its status and refuses every other move', function (string $state) {
    $lifecycle = new CourseLifecycle(...lifecycleStates()[$state]);
    $allowed = LIFECYCLE_MOVES[$state];

    foreach (CourseMove::cases() as $move) {
        if (array_key_exists($move->value, $allowed)) {
            expect($lifecycle->next($move)->value)->toBe($allowed[$move->value], "{$state}: {$move->value}")
                ->and($lifecycle->allows($move))->toBeTrue();
        } else {
            expect(fn () => $lifecycle->next($move))->toThrow(CourseMoveNotAllowed::class)
                ->and($lifecycle->allows($move))->toBeFalse("{$state}: {$move->value} should be refused");
        }
    }

    expect(array_map(fn (CourseMove $move): string => $move->value, $lifecycle->moves()))->toEqualCanonicalizing(array_keys($allowed));
})->with(array_keys(LIFECYCLE_MOVES));

it('covers every status and every move', function () {
    $statuses = array_values(array_unique(array_map(fn (array $state): string => $state[0]->value, lifecycleStates())));
    $moves = array_values(array_unique(array_merge(...array_map(array_keys(...), array_values(LIFECYCLE_MOVES)))));

    expect($statuses)->toEqualCanonicalizing(array_map(fn (CourseStatus $status): string => $status->value, CourseStatus::cases()))
        ->and($moves)->toEqualCanonicalizing(array_map(fn (CourseMove $move): string => $move->value, CourseMove::cases()));
});

it('allows no move for a retired course', function () {
    expect((new CourseLifecycle(CourseStatus::Retired, false, true))->moves())->toBe([]);
});

it('is open for editing only as a draft, published or suspended course without an open review', function (string $state, bool $open) {
    $lifecycle = new CourseLifecycle(...lifecycleStates()[$state]);

    expect($lifecycle->isOpenForEditing())->toBe($open);

    if ($open) {
        $lifecycle->assertOpenForEditing();
    } else {
        expect(fn () => $lifecycle->assertOpenForEditing())->toThrow(CourseNotEditable::class);
    }
})->with([
    ['draft', true], ['published', true], ['suspended', true],
    ['in review', false], ['published, changes in review', false], ['suspended, changes in review', false],
    ['archived, never published', false], ['archived, has a version', false], ['retired', false],
]);

it('says why a course is not open for editing', function (string $state, string $message) {
    expect(fn () => (new CourseLifecycle(...lifecycleStates()[$state]))->assertOpenForEditing())->toThrow(CourseNotEditable::class, $message);
})->with([
    ['in review', 'This course is in review and cannot be changed. Withdraw the review to keep editing.'],
    ['published, changes in review', 'This course is in review and cannot be changed. Withdraw the review to keep editing.'],
    ['archived, has a version', 'This course is archived and cannot be changed. Restore it first.'],
    ['retired', 'This course is retired and cannot be changed.'],
]);

it('can be deleted only when it was never published and is a draft or archived', function (string $state, bool $deletable) {
    $lifecycle = new CourseLifecycle(...lifecycleStates()[$state]);

    expect($lifecycle->canBeDeleted())->toBe($deletable);

    if (! $deletable) {
        expect(fn () => $lifecycle->assertCanBeDeleted())->toThrow(CourseNotDeletable::class);
    }
})->with([
    ['draft', true], ['archived, never published', true],
    ['in review', false], ['published', false], ['published, changes in review', false], ['suspended', false],
    ['archived, has a version', false], ['retired', false],
]);

it('tells a published course to be archived or retired, and a course in review to be decided first', function () {
    expect(fn () => (new CourseLifecycle(CourseStatus::Published, false, true))->assertCanBeDeleted())
        ->toThrow(CourseNotDeletable::class, 'A course that has been published cannot be deleted. Archive or retire it instead.')
        ->and(fn () => (new CourseLifecycle(CourseStatus::Review, true, false))->assertCanBeDeleted())
        ->toThrow(CourseNotDeletable::class, 'This course is in review. Withdraw or decide the review before deleting it.');
});

it('asks for a note when a course is sent back, suspended or retired', function () {
    $needing = array_values(array_filter(CourseMove::cases(), fn (CourseMove $move): bool => $move->needsNote()));

    expect($needing)->toBe([CourseMove::SendBack, CourseMove::Suspend, CourseMove::Retire]);
});
