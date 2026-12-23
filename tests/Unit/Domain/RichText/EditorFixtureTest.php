<?php

declare(strict_types=1);

/*
 * The editor and the server describe the same list of allowed parts in two
 * languages (openspec: rich-text, "Rich text is a structured document";
 * design decision 8). tests/Fixtures/RichText/every-part.json is a document
 * exported from the editor that uses every part and mark it can produce. If
 * the cleaner drops any of it, the two lists have drifted apart.
 *
 * The export carries the editor's default attributes (a cell's span of 1, a
 * link's target), which the server does not store, so the document is not
 * expected back unchanged: every part, every mark and all the text is.
 */

use App\Domain\RichText\DocumentSchema;
use App\Domain\RichText\DocumentText;
use App\Domain\RichText\DocumentWalk;
use Tests\Unit\Domain\RichText\Doc;

require_once __DIR__.'/Support.php';

/**
 * @return array<string, mixed>
 */
function editorExport(): array
{
    return json_decode((string) file_get_contents(dirname(__DIR__, 3).'/Fixtures/RichText/every-part.json'), true, flags: JSON_THROW_ON_ERROR);
}

/**
 * How often each part type and each mark occurs.
 *
 * @param  array<string, mixed>|null  $document
 * @return array{parts: array<string, int>, marks: array<string, int>}
 */
function partsAndMarks(?array $document): array
{
    $parts = [];
    $marks = [];

    foreach (DocumentWalk::parts($document) as ['part' => $part]) {
        $parts[$part['type']] = ($parts[$part['type']] ?? 0) + 1;

        foreach ($part['marks'] ?? [] as $mark) {
            $marks[$mark['type']] = ($marks[$mark['type']] ?? 0) + 1;
        }
    }

    ksort($parts);
    ksort($marks);

    return ['parts' => $parts, 'marks' => $marks];
}

it('uses every part and every mark the server allows', function () {
    $used = partsAndMarks(editorExport());
    $allowed = [...DocumentSchema::BLOCKS, ...DocumentSchema::INLINE, 'listItem', 'tableRow', 'tableHeader', 'tableCell'];

    sort($allowed);

    expect(array_keys($used['parts']))->toBe($allowed)
        ->and(array_keys($used['marks']))->toEqualCanonicalizing(DocumentSchema::MARKS);
});

it('keeps every part, every mark and all the text of what the editor produces', function () {
    $export = editorExport();
    $clean = Doc::cleaner()->clean($export);

    expect(partsAndMarks($clean))->toBe(partsAndMarks($export))
        ->and(DocumentText::of($clean))->toBe(DocumentText::of($export));
});

it('changes nothing when the cleaned document is cleaned again', function () {
    $clean = Doc::cleaner()->clean(editorExport());

    expect(Doc::cleaner()->clean($clean))->toBe($clean);
});

it('stores none of the editor\'s default attributes', function () {
    $clean = json_encode(Doc::cleaner()->clean(editorExport()));

    expect($clean)->not->toContain('colspan')
        ->not->toContain('rowspan')
        ->not->toContain('colwidth')
        ->not->toContain('"target"')
        ->not->toContain('"rel"')
        ->not->toContain('"class"');
});
