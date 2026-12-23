<?php

declare(strict_types=1);

/*
 * The accessibility check (A11Y-09; openspec: rich-text, "Accessibility
 * check"). One test per rule, each naming the code and the part's path.
 */

use App\Domain\RichText\AccessibilityCheck;
use App\Domain\RichText\Issue;
use Tests\Unit\Domain\RichText\Doc;

require_once __DIR__.'/Support.php';

/**
 * @param  array<string, mixed>|null  $document
 * @return list<array{0: string, 1: list<int>}>
 */
function accessibilityIssues(?array $document): array
{
    $check = new AccessibilityCheck(['click here', 'here', 'read more', 'এখানে ক্লিক করুন']);

    return array_map(fn (Issue $issue): array => [$issue->code, $issue->path], $check->run($document));
}

it('finds nothing in a document without problems', function () {
    $document = Doc::of(
        Doc::heading(2, 'Safety'),
        Doc::heading(3, 'Goggles'),
        Doc::heading(2, 'Tools'),
        Doc::p('Read the ', Doc::link('workshop safety guide', 'https://example.org/guide'), ' or write to ', Doc::link('trainer@example.org', 'mailto:trainer@example.org')),
        Doc::table([['Tool', 'Use'], ['Drill', 'Holes']]),
        Doc::image(),
        Doc::image(['alt' => '', 'decorative' => true]),
        Doc::formula('\frac{a}{b}', block: true),
    );

    expect(accessibilityIssues($document))->toBe([])
        ->and(accessibilityIssues(null))->toBe([]);
});

it('reports an image with neither alternative text nor a decorative mark', function () {
    expect(accessibilityIssues(Doc::of(Doc::p('Intro'), Doc::image(['alt' => '  ']))))
        ->toBe([[Issue::IMAGE_ALT_MISSING, [1]]]);
});

it('reports alternative text that is a file name', function (string $alt) {
    expect(accessibilityIssues(Doc::of(Doc::image(['alt' => $alt]))))->toBe([[Issue::IMAGE_ALT_FILE_NAME, [0]]]);
})->with(['IMG_2041.JPG', 'drill-press.png', 'image 3', 'Screenshot-12']);

it('reports a link whose text is a generic phrase', function (string $text) {
    $document = Doc::of(Doc::p('For the guide ', Doc::link($text, 'https://example.org/guide')));

    expect(accessibilityIssues($document))->toBe([[Issue::LINK_TEXT_GENERIC, [0, 1]]]);
})->with(['click here', 'Click here!', 'HERE', 'Read more…', 'এখানে ক্লিক করুন']);

it('reports a link whose text is its own address', function (string $text) {
    $document = Doc::of(Doc::p(Doc::link($text, 'https://example.org/guide')));

    expect(accessibilityIssues($document))->toBe([[Issue::LINK_TEXT_ADDRESS, [0, 0]]]);
})->with(['https://example.org/guide', 'www.example.org/guide', 'http://other.example.org']);

it('reports a link whose text is only spaces', function () {
    expect(accessibilityIssues(Doc::of(Doc::p('See', Doc::link('  ', 'https://example.org/guide')))))
        ->toBe([[Issue::LINK_TEXT_EMPTY, [0, 1]]]);
});

it('reads a link formatted in pieces as one link', function () {
    $href = 'https://example.org/guide';
    $document = Doc::of(Doc::p(
        Doc::text('click ', [['type' => 'link', 'attrs' => ['href' => $href]]]),
        Doc::text('here', [['type' => 'bold'], ['type' => 'link', 'attrs' => ['href' => $href]]]),
        Doc::link('here', 'https://example.org/other'),
    ));

    expect(accessibilityIssues($document))->toBe([[Issue::LINK_TEXT_GENERIC, [0, 0]], [Issue::LINK_TEXT_GENERIC, [0, 2]]]);
});

it('reports a heading with no text', function () {
    expect(accessibilityIssues(Doc::of(Doc::heading(2, ''), Doc::heading(3, 'After'))))
        ->toBe([[Issue::HEADING_EMPTY, [0]]]);
});

it('reports a heading that skips a level', function () {
    $document = Doc::of(Doc::heading(2, 'Safety'), Doc::heading(4, 'Goggles'), Doc::heading(2, 'Tools'), Doc::heading(3, 'Drill'));

    expect(accessibilityIssues($document))->toBe([[Issue::HEADING_SKIPPED, [1]]]);
});

it('reports a first heading below level 2', function () {
    expect(accessibilityIssues(Doc::of(Doc::heading(3, 'Goggles'))))->toBe([[Issue::HEADING_SKIPPED, [0]]]);
});

it('reports a table with no header cell', function () {
    $document = Doc::of(Doc::p('Intro'), Doc::table([['Drill', 'Holes'], ['Saw', 'Cuts']], header: false));

    expect(accessibilityIssues($document))->toBe([[Issue::TABLE_HEADERS_MISSING, [1]]]);
});

it('reports a formula that cannot be read', function (string $latex) {
    expect(accessibilityIssues(Doc::of(Doc::p('Area ', Doc::formula($latex)))))->toBe([[Issue::FORMULA_UNREADABLE, [0, 1]]]);
})->with(['', '\frac{a}{b', 'a}{b', '}{']);

it('accepts escaped braces in a formula', function () {
    expect(accessibilityIssues(Doc::of(Doc::formula('\{a, b\} \cup \{c', block: true))))->toBe([]);
});

it('gives each issue a message and a short excerpt', function () {
    $check = new AccessibilityCheck(['here']);
    $issue = $check->run(Doc::of(Doc::p(Doc::link('here', 'https://example.org/'.str_repeat('a', 80)))))[0];
    $long = $check->run(Doc::of(Doc::heading(4, str_repeat('Long heading ', 10))))[0];

    expect($issue->message())->toBe('This link text does not say where the link goes. Describe the destination.')
        ->and($issue->excerpt)->toBe('here')
        ->and(mb_strlen($long->excerpt))->toBe(60)
        ->and(array_keys(Issue::MESSAGES))->toHaveCount(10);
});

it('has every message in both language files', function (string $locale) {
    $lines = json_decode((string) file_get_contents(dirname(__DIR__, 4)."/lang/{$locale}.json"), true);

    foreach (Issue::MESSAGES as $message) {
        expect($lines)->toHaveKey($message);
    }
})->with(['en', 'bn']);
