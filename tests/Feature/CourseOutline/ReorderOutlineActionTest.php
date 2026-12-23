<?php

declare(strict_types=1);

/*
 * Saving a new order of the outline (CRS-04; openspec: course-outline,
 * "Reordering the outline", "A stale order is refused"; audit-log, "Course
 * outline changes are audited").
 */

use App\Actions\CourseOutline\DeleteLesson;
use App\Actions\CourseOutline\ReorderOutline;
use App\Domain\Courses\OutlineChanged;
use App\Enums\AuditAction;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    ['organization' => $this->organization, 'teacher' => $this->teacher] = curriculumOrganization();

    $this->course = createCourse($this->teacher, $this->organization);
    $this->a = addModule($this->teacher, $this->organization, $this->course, 'A');
    $this->b = addModule($this->teacher, $this->organization, $this->course, 'B');

    foreach (['A1', 'A2'] as $title) {
        $this->{$title} = addLesson($this->teacher, $this->organization, $this->course, $this->a, ['title' => $title]);
    }
    $this->B1 = addLesson($this->teacher, $this->organization, $this->course, $this->b, ['title' => 'B1']);
});

/**
 * @param  list<array{0: object, 1: list<object>}>  $order
 */
function reorder(array $order): void
{
    $payload = array_map(fn (array $entry): array => [
        'module' => $entry[0]->public_id,
        'lessons' => array_map(fn (object $lesson): string => $lesson->public_id, $entry[1]),
    ], $order);

    withinOrganization(test()->organization, fn () => app(ReorderOutline::class)->handle(test()->teacher, test()->organization, test()->course, $payload));
}

it('moves a lesson to the top of another module', function () {
    reorder([[$this->a, [$this->A1]], [$this->b, [$this->A2, $this->B1]]]);

    expect(outlineOf($this->organization, $this->course))->toBe(['A' => ['A1'], 'B' => ['A2', 'B1']])
        ->and(outlinePositions($this->organization, $this->course))->toBe(['modules' => [1, 2], 'lessons' => ['A' => [1], 'B' => [1, 2]]]);

    $entry = auditEntries($this->organization, AuditAction::CourseOutlineReordered)->sole();

    expect($entry->actor_id)->toBe($this->teacher->id)
        ->and($entry->subject_public_id)->toBe($this->course->public_id)
        ->and($entry->metadata)->toBe([
            'lessons_moved' => [['lesson' => 'A2', 'from' => 'A', 'to' => 'B']],
            'lessons_reordered' => 1,
        ]);
});

it('reorders modules and keeps each module\'s lessons in their own order', function () {
    reorder([[$this->b, [$this->B1]], [$this->a, [$this->A1, $this->A2]]]);

    expect(outlineOf($this->organization, $this->course))->toBe(['B' => ['B1'], 'A' => ['A1', 'A2']])
        ->and(auditEntries($this->organization, AuditAction::CourseOutlineReordered)->sole()->metadata)->toBe(['modules_moved' => ['B', 'A']]);
});

it('reorders lessons inside a module', function () {
    reorder([[$this->a, [$this->A2, $this->A1]], [$this->b, [$this->B1]]]);

    expect(outlineOf($this->organization, $this->course)['A'])->toBe(['A2', 'A1'])
        ->and(auditEntries($this->organization, AuditAction::CourseOutlineReordered)->sole()->metadata)->toBe(['lessons_reordered' => 2]);
});

it('records nothing when the order is the stored one', function () {
    reorder([[$this->a, [$this->A1, $this->A2]], [$this->b, [$this->B1]]]);

    expect(auditEntries($this->organization, AuditAction::CourseOutlineReordered))->toHaveCount(0);
});

it('refuses an order that names a module of another course', function () {
    $other = createCourse($this->teacher, $this->organization, ['code' => 'WLD-102']);
    $foreign = addModule($this->teacher, $this->organization, $other, 'Theirs');

    expect(fn () => reorder([[$this->a, [$this->A1]], [$this->b, [$this->B1]], [$foreign, [$this->A2]]]))
        ->toThrow(OutlineChanged::class);

    expect(outlineOf($this->organization, $this->course))->toBe(['A' => ['A1', 'A2'], 'B' => ['B1']])
        ->and(outlineOf($this->organization, $other))->toBe(['Theirs' => []]);
});

it('refuses a stale order after someone else deleted a lesson', function () {
    withinOrganization($this->organization, fn () => app(DeleteLesson::class)->handle($this->teacher, $this->organization, $this->course, $this->A2));

    // The second editor still sees A2 and moves it.
    expect(fn () => reorder([[$this->a, [$this->A1]], [$this->b, [$this->A2, $this->B1]]]))
        ->toThrow(OutlineChanged::class, 'The outline has changed since you opened it. Reload the page and try again.');

    expect(outlineOf($this->organization, $this->course))->toBe(['A' => ['A1'], 'B' => ['B1']])
        ->and(auditEntries($this->organization, AuditAction::CourseOutlineReordered))->toHaveCount(0);
});
