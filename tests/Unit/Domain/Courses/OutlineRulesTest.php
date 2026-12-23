<?php

declare(strict_types=1);

/*
 * The rules of a course outline (CRS-04, CRS-05; openspec: course-outline,
 * "A stale order is refused", "External link lessons", "Lesson types").
 */

use App\Domain\Courses\InvalidLessonLink;
use App\Domain\Courses\OutlineChanged;
use App\Domain\Courses\OutlineLimitExceeded;
use App\Domain\Courses\OutlineRules;
use App\Enums\LessonType;

const OUTLINE_MODULES = ['m1', 'm2'];
const OUTLINE_LESSONS = ['a', 'b', 'c'];

it('accepts the current order and any rearrangement of it', function (array $order) {
    OutlineRules::assertCompleteOrder(OUTLINE_MODULES, OUTLINE_LESSONS, $order);

    expect(true)->toBeTrue();
})->with([
    'as it is' => [[['module' => 'm1', 'lessons' => ['a', 'b']], ['module' => 'm2', 'lessons' => ['c']]]],
    'modules swapped' => [[['module' => 'm2', 'lessons' => ['c']], ['module' => 'm1', 'lessons' => ['a', 'b']]]],
    'a lesson moved to the other module' => [[['module' => 'm1', 'lessons' => ['a']], ['module' => 'm2', 'lessons' => ['b', 'c']]]],
    'a module left empty' => [[['module' => 'm1', 'lessons' => []], ['module' => 'm2', 'lessons' => ['c', 'a', 'b']]]],
]);

it('refuses an order that no longer matches the outline', function (array $order) {
    expect(fn () => OutlineRules::assertCompleteOrder(OUTLINE_MODULES, OUTLINE_LESSONS, $order))
        ->toThrow(OutlineChanged::class, 'The outline has changed since you opened it. Reload the page and try again.');
})->with([
    'a lesson missing' => [[['module' => 'm1', 'lessons' => ['a']], ['module' => 'm2', 'lessons' => ['c']]]],
    'an unknown lesson' => [[['module' => 'm1', 'lessons' => ['a', 'b', 'x']], ['module' => 'm2', 'lessons' => ['c']]]],
    'a lesson twice' => [[['module' => 'm1', 'lessons' => ['a', 'b', 'c']], ['module' => 'm2', 'lessons' => ['c']]]],
    'a module missing' => [[['module' => 'm1', 'lessons' => ['a', 'b', 'c']]]],
    'an unknown module' => [[['module' => 'm1', 'lessons' => ['a', 'b']], ['module' => 'mx', 'lessons' => ['c']]]],
    'a module twice' => [[['module' => 'm1', 'lessons' => ['a', 'b']], ['module' => 'm1', 'lessons' => ['c']], ['module' => 'm2', 'lessons' => []]]],
]);

it('refuses a fifty-first module, a hundred-and-first lesson and a sixth objective', function () {
    OutlineRules::assertRoomForModule(49);
    OutlineRules::assertRoomForLesson(99);
    OutlineRules::assertObjectives(['1', '2', '3', '4', '5']);

    expect(fn () => OutlineRules::assertRoomForModule(50))->toThrow(OutlineLimitExceeded::class, 'A course can have at most :max modules.');
    expect(fn () => OutlineRules::assertRoomForLesson(100))->toThrow(OutlineLimitExceeded::class, 'A module can have at most :max lessons.');
    expect(fn () => OutlineRules::assertObjectives(['1', '2', '3', '4', '5', '6']))->toThrow(OutlineLimitExceeded::class, 'A lesson can have at most :max objectives.');
});

it('refuses an order that puts more than a hundred lessons in one module', function () {
    $lessons = array_map(fn (int $n): string => "l{$n}", range(1, 101));

    expect(fn () => OutlineRules::assertCompleteOrder(['m1'], $lessons, [['module' => 'm1', 'lessons' => $lessons]]))
        ->toThrow(OutlineLimitExceeded::class);
});

it('accepts a plain web address', function (string $url) {
    expect(OutlineRules::assertLink(" {$url} "))->toBe($url);
})->with(['http://example.com', 'https://example.com/path?x=1#part']);

it('refuses anything that is not a plain web address', function (?string $url) {
    expect(fn () => OutlineRules::assertLink($url))->toThrow(InvalidLessonLink::class);
})->with(['javascript:alert(1)', 'data:text/html,hello', 'example', 'ftp://example.com/file', 'https://', '', null]);

it('counts exactly four lesson types as activities', function () {
    $activities = array_values(array_filter(LessonType::cases(), fn (LessonType $type) => $type->isActivity()));

    expect(LessonType::cases())->toHaveCount(8)
        ->and($activities)->toBe([LessonType::LiveSession, LessonType::Quiz, LessonType::Assignment, LessonType::Practical])
        ->and(LessonType::ExternalLink->hasLink())->toBeTrue()
        ->and(LessonType::Video->hasLink())->toBeFalse();
});

it('labels every lesson type in both interface languages', function (LessonType $type) {
    foreach (['en', 'bn'] as $locale) {
        $lines = json_decode((string) file_get_contents(__DIR__."/../../../../lang/{$locale}.json"), true, flags: JSON_THROW_ON_ERROR);

        expect($lines)->toHaveKey($type->label());
    }
})->with(LessonType::cases());
