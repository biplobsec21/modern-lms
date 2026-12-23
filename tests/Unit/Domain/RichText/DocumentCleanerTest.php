<?php

declare(strict_types=1);

/*
 * Cleaning a rich-text document (CRS-21; openspec: rich-text, "Documents are
 * cleaned when saved", "Headings", "Links", "Tables", "Language of parts",
 * "Images in a document").
 */

use App\Domain\RichText\DocumentImages;
use App\Domain\RichText\DocumentText;
use App\Domain\RichText\InvalidDocument;
use Tests\Unit\Domain\RichText\Doc;

require_once __DIR__.'/Support.php';

it('returns a document of allowed parts unchanged', function () {
    $document = Doc::of(
        Doc::heading(2, 'Safety'),
        Doc::p('Wear ', Doc::text('goggles', [['type' => 'bold'], ['type' => 'italic']]), '.', ['type' => 'hardBreak'], Doc::formula('x^2')),
        Doc::bullets(Doc::p('One'), Doc::p('Two')),
        ['type' => 'orderedList', 'attrs' => ['start' => 3], 'content' => [['type' => 'listItem', 'content' => [Doc::p('Three')]]]],
        ['type' => 'blockquote', 'content' => [Doc::p('Measure twice.')]],
        ['type' => 'codeBlock', 'content' => [Doc::text('G01 X10')]],
        ['type' => 'horizontalRule'],
        Doc::table([['Tool', 'Use'], ['Drill', 'Holes']]),
        Doc::image(['width' => 800, 'height' => 600]),
        Doc::formula('\frac{a}{b}', block: true),
        Doc::p(
            Doc::link('Safety guide', 'https://example.org/guide'),
            Doc::text('নিরাপত্তা', [['type' => 'language', 'attrs' => ['code' => 'bn']]]),
            Doc::text('2', [['type' => 'superscript']]),
            Doc::text('2', [['type' => 'subscript']]),
            Doc::text('rm', [['type' => 'code']]),
        ),
    );

    expect(Doc::cleaner()->clean($document))->toBe($document);
});

it('stores a document with nothing to read as no content', function (?array $document) {
    expect(Doc::cleaner()->clean($document))->toBeNull();
})->with([
    'nothing' => [null],
    'no parts' => [Doc::of()],
    'an empty paragraph' => [Doc::of(Doc::p())],
    'only spaces' => [Doc::of(Doc::p('   '))],
    'only a rule' => [Doc::of(['type' => 'horizontalRule'])],
]);

it('removes a part that is not allowed, with what it contains', function () {
    $clean = Doc::cleaner()->clean(Doc::of(
        Doc::p('Kept'),
        ['type' => 'script', 'content' => [Doc::p('alert(1)')]],
        ['type' => 'iframe', 'attrs' => ['src' => 'https://example.org']],
    ));

    expect($clean)->toBe(Doc::of(Doc::p('Kept')));
});

it('removes a part that sits where it may not', function () {
    $clean = Doc::cleaner()->clean(Doc::of(
        Doc::p('Kept'),
        ['type' => 'tableRow', 'content' => [['type' => 'tableCell', 'content' => [Doc::p('Stray')]]]],
        ['type' => 'listItem', 'content' => [Doc::p('Stray')]],
        Doc::text('Loose text'),
        Doc::p(Doc::p('A paragraph inside a paragraph')),
    ));

    expect($clean)->toBe(Doc::of(Doc::p('Kept'), Doc::p()));
});

it('removes attributes that are not allowed', function () {
    $paragraph = ['type' => 'paragraph', 'attrs' => ['style' => 'color:red', 'onclick' => 'x()', 'textAlign' => 'center'], 'content' => [Doc::text('Plain')]];
    $code = ['type' => 'codeBlock', 'attrs' => ['language' => 'js'], 'content' => [Doc::text('x', [['type' => 'bold']])]];

    expect(Doc::cleaner()->clean(Doc::of($paragraph, $code)))
        ->toBe(Doc::of(Doc::p('Plain'), ['type' => 'codeBlock', 'content' => [Doc::text('x')]]));
});

it('removes a mark that is not allowed and keeps its text', function () {
    $clean = Doc::cleaner()->clean(Doc::of(Doc::p(Doc::text('Red', [
        ['type' => 'textStyle', 'attrs' => ['color' => '#f00']],
        ['type' => 'underline'],
        ['type' => 'bold', 'attrs' => ['class' => 'x']],
        ['type' => 'bold'],
    ]))));

    expect($clean)->toBe(Doc::of(Doc::p(Doc::text('Red', [['type' => 'bold']]))));
});

it('refuses what is not a document', function (mixed $input) {
    expect(fn () => Doc::cleaner()->clean($input))->toThrow(InvalidDocument::class);
})->with([
    'markup' => ['<p>Hello</p>'],
    'a list' => [[Doc::p('Hello')]],
    'another root' => [['type' => 'paragraph', 'content' => []]],
    'content that is not a list' => [['type' => 'doc', 'content' => ['a' => Doc::p('x')]]],
    'content that is text' => [['type' => 'doc', 'content' => 'Hello']],
]);

it('brings a heading to the nearest allowed level', function (mixed $level, int $stored) {
    $clean = Doc::cleaner()->clean(Doc::of(['type' => 'heading', 'attrs' => ['level' => $level], 'content' => [Doc::text('Title')]]));

    expect($clean['content'][0]['attrs'])->toBe(['level' => $stored]);
})->with([
    'level 1' => [1, 2],
    'level 2' => [2, 2],
    'level 4' => [4, 4],
    'level 6' => [6, 4],
    'no level' => [null, 2],
    'a word' => ['big', 2],
]);

it('keeps a link to a web or email address', function (string $href) {
    $clean = Doc::cleaner()->clean(Doc::of(Doc::p(Doc::text('Guide', [['type' => 'link', 'attrs' => ['href' => $href, 'target' => '_self', 'class' => 'x']]]))));

    expect($clean['content'][0]['content'][0]['marks'])->toBe([['type' => 'link', 'attrs' => ['href' => $href]]]);
})->with(['https://example.org/a?b=c#d', 'http://example.org', 'mailto:trainer@example.org']);

it('removes a link with any other address and keeps its text', function (mixed $href) {
    $clean = Doc::cleaner()->clean(Doc::of(Doc::p(Doc::text('Guide', [['type' => 'link', 'attrs' => ['href' => $href]]]))));

    expect($clean)->toBe(Doc::of(Doc::p('Guide')));
})->with([
    'script' => ['javascript:alert(1)'],
    'data' => ['data:text/html,<script>alert(1)</script>'],
    'a path' => ['/demo/courses'],
    'no host' => ['https://'],
    'ftp' => ['ftp://example.org/file'],
    'mailto without an address' => ['mailto:nobody'],
    'not text' => [['https://example.org']],
    'missing' => [null],
]);

it('stores a spanning cell as a single cell', function () {
    $table = ['type' => 'table', 'content' => [['type' => 'tableRow', 'content' => [
        ['type' => 'tableHeader', 'attrs' => ['colspan' => 2, 'rowspan' => 3, 'colwidth' => [120]], 'content' => [Doc::p('Tool')]],
    ]]]];

    expect(Doc::cleaner()->clean(Doc::of($table)))
        ->toBe(Doc::of(['type' => 'table', 'content' => [['type' => 'tableRow', 'content' => [['type' => 'tableHeader', 'content' => [Doc::p('Tool')]]]]]]));
});

it('keeps an emptied cell in its row and drops a table inside a table', function () {
    $inner = Doc::table([['Inner']]);
    $table = ['type' => 'table', 'content' => [['type' => 'tableRow', 'content' => [
        ['type' => 'tableCell', 'content' => [$inner]],
        ['type' => 'tableCell', 'content' => [Doc::p('Kept')]],
    ]]]];

    $clean = Doc::cleaner()->clean(Doc::of($table));

    expect($clean['content'][0]['content'][0]['content'])->toBe([
        ['type' => 'tableCell', 'content' => [['type' => 'paragraph']]],
        ['type' => 'tableCell', 'content' => [Doc::p('Kept')]],
    ]);
});

it('drops a table hidden deeper inside a cell, and still allows one after the table', function (Closure $wrap) {
    $inner = Doc::table([['Inner']]);
    $table = ['type' => 'table', 'content' => [['type' => 'tableRow', 'content' => [
        ['type' => 'tableCell', 'content' => [Doc::p('Kept'), $wrap($inner)]],
    ]]]];

    $clean = Doc::cleaner()->clean(Doc::of($table, ['type' => 'blockquote', 'content' => [$inner]]));

    expect(json_encode($clean['content'][0]))->not->toContain('Inner')
        ->and($clean['content'][0]['content'][0]['content'][0]['content'])->toBe([Doc::p('Kept')])
        ->and($clean['content'][1])->toBe(['type' => 'blockquote', 'content' => [$inner]]);
})->with([
    'in a quotation' => [fn (array $inner): array => ['type' => 'blockquote', 'content' => [$inner]]],
    'in a list' => [fn (array $inner): array => Doc::bullets($inner)],
    'in a quotation in a list' => [fn (array $inner): array => Doc::bullets(['type' => 'blockquote', 'content' => [$inner]])],
]);

it('keeps a language from the list and removes any other', function () {
    $clean = Doc::cleaner()->clean(Doc::of(Doc::p(
        Doc::text('নিরাপত্তা', [['type' => 'language', 'attrs' => ['code' => 'BN']]]),
        Doc::text('Sicherheit', [['type' => 'language', 'attrs' => ['code' => 'de']]]),
        Doc::text('x', [['type' => 'language']]),
    )));

    expect($clean)->toBe(Doc::of(Doc::p(
        Doc::text('নিরাপত্তা', [['type' => 'language', 'attrs' => ['code' => 'bn']]]),
        'Sicherheit',
        'x',
    )));
});

it('removes an image that holds an address instead of a file', function (array $attrs) {
    $clean = Doc::cleaner()->clean(Doc::of(Doc::p('Kept'), ['type' => 'image', 'attrs' => $attrs]));

    expect($clean)->toBe(Doc::of(Doc::p('Kept')));
})->with([
    'a web address' => [['src' => 'https://example.org/a.png', 'alt' => 'A']],
    'an address as the file' => [['file' => 'https://example.org/a.png', 'alt' => 'A']],
    'a path as the file' => [['file' => '../../etc/passwd', 'alt' => 'A']],
    'no file' => [['alt' => 'A']],
]);

it('keeps only the image attributes it knows', function () {
    $clean = Doc::cleaner()->clean(Doc::of(['type' => 'image', 'attrs' => [
        'file' => strtolower(Doc::FILE), 'alt' => '  A drill press  ', 'decorative' => 'yes',
        'width' => 800, 'height' => 0, 'src' => 'https://example.org/a.png', 'onerror' => 'x()',
    ]]));

    expect($clean['content'][0]['attrs'])->toBe(['file' => Doc::FILE, 'alt' => 'A drill press', 'decorative' => false, 'width' => 800]);
});

it('gives a decorative image no alternative text', function () {
    $clean = Doc::cleaner()->clean(Doc::of(Doc::image(['alt' => 'Border', 'decorative' => true])));

    expect($clean['content'][0]['attrs'])->toBe(['file' => Doc::FILE, 'alt' => '', 'decorative' => true]);
});

it('drops a formula without source text and trims the rest', function () {
    $clean = Doc::cleaner()->clean(Doc::of(
        Doc::p(['type' => 'formula', 'attrs' => ['latex' => ['x']]], 'Kept'),
        ['type' => 'formulaBlock', 'attrs' => ['latex' => "  x^2 \n", 'display' => true, 'class' => 'x']],
    ));

    expect($clean)->toBe(Doc::of(Doc::p('Kept'), Doc::formula('x^2', block: true)));
});

it('lists the files a document refers to once each, in order', function () {
    $second = '01JABCDEFGHJKMNPQRSTVWXYZ1';
    $document = Doc::of(Doc::image(), Doc::table([['A']]), Doc::bullets(Doc::image(['file' => $second])), Doc::image());

    expect(DocumentImages::ids($document))->toBe([Doc::FILE, $second])
        ->and(DocumentImages::ids(null))->toBe([])
        ->and(DocumentImages::parts($document)[1]['path'])->toBe([2, 0, 0]);
});

it('turns plain text into one paragraph per line and back', function () {
    $document = DocumentText::fromPlainText("Wear goggles.\r\n\r\n  Tie back long hair.  \n");

    expect($document)->toBe(Doc::of(Doc::p('Wear goggles.'), Doc::p('Tie back long hair.')))
        ->and(DocumentText::of($document))->toBe("Wear goggles.\nTie back long hair.")
        ->and(DocumentText::fromPlainText(null))->toBeNull()
        ->and(DocumentText::fromPlainText("  \n "))->toBeNull()
        ->and(DocumentText::of(null))->toBe('');
});

it('reads the text of every kind of part', function () {
    $document = Doc::of(
        Doc::heading(2, 'Tools'),
        Doc::bullets(Doc::p('Drill'), Doc::p('Saw')),
        Doc::table([['Name', 'Use']]),
        Doc::p('Area is ', Doc::formula('a^2')),
        Doc::formula('E=mc^2', block: true),
    );

    expect(DocumentText::of($document))->toBe("Tools\nDrill\nSaw\nName\nUse\nArea is a^2\nE=mc^2");
});
