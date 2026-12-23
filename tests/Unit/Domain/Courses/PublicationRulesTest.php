<?php

declare(strict_types=1);

/*
 * The checks before publication (CRS-08; openspec: course-lifecycle,
 * "Publication checks", "Publication warnings").
 */

use App\Domain\Courses\PublicationFacts;
use App\Domain\Courses\PublicationReport;
use App\Domain\Courses\PublicationRules;

const IMAGE_FILE = '01JABCDEFGHJKMNPQRSTVWXYZ0';

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function snapshotLesson(array $overrides = []): array
{
    return [
        'key' => 'L1', 'title' => 'Workshop rules', 'type' => 'text', 'estimated_minutes' => 20, 'objectives' => [],
        'body' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Wear goggles.']]]]],
        'instructor_guidance' => null, 'url' => null,
        ...$overrides,
    ];
}

/**
 * A course that is ready, with the given parts replaced.
 *
 * @param  array<string, mixed>  $details
 * @param  list<array<string, mixed>>|null  $modules
 * @return array{details: array<string, mixed>, modules: list<array<string, mixed>>}
 */
function readySnapshot(array $details = [], ?array $modules = null): array
{
    return [
        'details' => [
            'title' => 'Welding Basics', 'code' => 'WLD-101', 'description' => 'Safe arc welding for beginners.',
            'level' => 'Level 1', 'language' => 'en', 'duration_minutes' => 2400, 'category' => 'Construction trades',
            'outcomes' => ['Strike and hold an arc'],
            ...$details,
        ],
        'modules' => $modules ?? [['key' => 'M1', 'title' => 'Basics', 'summary' => null, 'lessons' => [snapshotLesson()]]],
    ];
}

/**
 * @return list<array{code: string, name: string}>
 */
function blockersOf(array $snapshot, ?PublicationFacts $facts = null): array
{
    return PublicationRules::report($snapshot, $facts ?? new PublicationFacts)->blockers;
}

it('finds nothing in the way of a ready course', function () {
    $report = PublicationRules::report(readySnapshot(), new PublicationFacts);

    expect($report->blockers)->toBe([])
        ->and($report->warnings)->toBe([])
        ->and($report->isReady())->toBeTrue();
});

it('blocks a course without a description', function (mixed $description) {
    expect(blockersOf(readySnapshot(['description' => $description])))->toBe([['code' => PublicationReport::DESCRIPTION_MISSING, 'name' => '']]);
})->with([null, '', "  \n "]);

it('blocks a course without an outcome', function () {
    expect(blockersOf(readySnapshot(['outcomes' => []])))->toBe([['code' => PublicationReport::OUTCOMES_MISSING, 'name' => '']]);
});

it('blocks a course whose owner is not an active member', function () {
    expect(blockersOf(readySnapshot(), new PublicationFacts(ownerIsActive: false)))->toBe([['code' => PublicationReport::OWNER_MISSING, 'name' => '']]);
});

it('blocks a course without a module', function () {
    expect(blockersOf(readySnapshot(modules: [])))->toBe([['code' => PublicationReport::MODULES_MISSING, 'name' => '']]);
});

it('blocks a module without a lesson and names it', function () {
    $modules = [
        ['key' => 'M1', 'title' => 'Basics', 'summary' => null, 'lessons' => [snapshotLesson()]],
        ['key' => 'M2', 'title' => 'Practice', 'summary' => null, 'lessons' => []],
    ];

    expect(blockersOf(readySnapshot(modules: $modules)))->toBe([['code' => PublicationReport::MODULE_EMPTY, 'name' => 'Practice']]);
});

it('blocks a text or reading lesson without a body and names it', function (string $type) {
    $modules = [['key' => 'M1', 'title' => 'Basics', 'summary' => null, 'lessons' => [snapshotLesson(['type' => $type, 'body' => null])]]];

    expect(blockersOf(readySnapshot(modules: $modules)))->toBe([['code' => PublicationReport::LESSON_BODY_MISSING, 'name' => 'Workshop rules']]);
})->with(['text', 'reading']);

it('does not ask other lesson types for a body', function (string $type) {
    $modules = [['key' => 'M1', 'title' => 'Basics', 'summary' => null, 'lessons' => [snapshotLesson(['type' => $type, 'body' => null])]]];

    expect(blockersOf(readySnapshot(modules: $modules)))->toBe([]);
})->with(['video', 'external_link', 'live_session', 'quiz', 'assignment', 'practical']);

it('blocks a lesson with an image that is not clean and names it', function () {
    $body = ['type' => 'doc', 'content' => [['type' => 'image', 'attrs' => ['file' => IMAGE_FILE, 'alt' => 'A drill press', 'decorative' => false]]]];
    $modules = [['key' => 'M1', 'title' => 'Basics', 'summary' => null, 'lessons' => [snapshotLesson(['body' => $body])]]];

    expect(blockersOf(readySnapshot(modules: $modules), new PublicationFacts(imagesNotClean: [IMAGE_FILE])))
        ->toBe([['code' => PublicationReport::LESSON_IMAGE_NOT_CLEAN, 'name' => 'Workshop rules']])
        // The same image, once clean, blocks nothing.
        ->and(blockersOf(readySnapshot(modules: $modules)))->toBe([]);
});

it('reports everything that is missing, in the order of the outline', function () {
    $modules = [
        ['key' => 'M1', 'title' => 'Basics', 'summary' => null, 'lessons' => [snapshotLesson(['title' => 'First', 'body' => null])]],
        ['key' => 'M2', 'title' => 'Practice', 'summary' => null, 'lessons' => []],
    ];

    $codes = array_column(blockersOf(readySnapshot(['description' => null, 'outcomes' => []], $modules), new PublicationFacts(ownerIsActive: false)), 'code');

    expect($codes)->toBe([
        PublicationReport::DESCRIPTION_MISSING, PublicationReport::OUTCOMES_MISSING, PublicationReport::OWNER_MISSING,
        PublicationReport::LESSON_BODY_MISSING, PublicationReport::MODULE_EMPTY,
    ]);
});

it('warns about activities that are not set up and about accessibility problems without blocking', function () {
    $modules = [['key' => 'M1', 'title' => 'Basics', 'summary' => null, 'lessons' => [
        snapshotLesson(),
        snapshotLesson(['key' => 'L2', 'title' => 'Safety quiz', 'type' => 'quiz', 'body' => null]),
        snapshotLesson(['key' => 'L3', 'title' => 'Bench practice', 'type' => 'practical', 'body' => null]),
    ]]];

    $report = PublicationRules::report(readySnapshot(modules: $modules), new PublicationFacts(lessonsWithAccessibilityProblems: ['L1']));

    expect($report->isReady())->toBeTrue()
        ->and($report->warnings)->toBe([
            ['code' => PublicationReport::ACTIVITIES_NOT_SET_UP, 'count' => 2],
            ['code' => PublicationReport::ACCESSIBILITY_PROBLEMS, 'count' => 1],
        ]);
});

it('has a message for every code', function () {
    $codes = (new ReflectionClass(PublicationReport::class))->getConstants();
    unset($codes['MESSAGES']);

    expect(array_keys(PublicationReport::MESSAGES))->toEqualCanonicalizing(array_values($codes));
});
