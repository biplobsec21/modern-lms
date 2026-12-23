<?php

declare(strict_types=1);

/*
 * The limits of a rich-text document (openspec: rich-text, "Document
 * limits", "Tables", "Formulas", "Images in a document"). Each is accepted
 * at the limit and refused one over.
 */

use App\Domain\RichText\DocumentRules;
use App\Domain\RichText\DocumentTooLarge;
use Tests\Unit\Domain\RichText\Doc;

require_once __DIR__.'/Support.php';

/**
 * Quotations nested until the innermost text sits at the given depth,
 * counting the document as level 1: doc > quotation... > paragraph > text.
 *
 * @return array<string, mixed>
 */
function nestedToDepth(int $depth): array
{
    $block = Doc::p('Deep');

    for ($level = 3; $level < $depth; $level++) {
        $block = ['type' => 'blockquote', 'content' => [$block]];
    }

    return Doc::of($block);
}

it('accepts text at the limit and refuses one character more', function () {
    $atLimit = Doc::of(Doc::p(str_repeat('a', 60_000)), Doc::p(str_repeat('ক', 40_000)));
    $over = Doc::of(Doc::p(str_repeat('a', 60_000)), Doc::p(str_repeat('ক', 40_001)));

    expect(Doc::cleaner()->clean($atLimit))->not->toBeNull()
        ->and(fn () => Doc::cleaner()->clean($over))->toThrow(DocumentTooLarge::class, 'The text can be at most :max characters.');
});

it('accepts parts at the limit and refuses one more', function () {
    // A paragraph and its text are two parts.
    $paragraphs = fn (int $count): array => Doc::of(...array_fill(0, $count, Doc::p('a')));

    expect(Doc::cleaner()->clean($paragraphs(DocumentRules::MAX_PARTS / 2)))->not->toBeNull()
        ->and(fn () => Doc::cleaner()->clean($paragraphs(DocumentRules::MAX_PARTS / 2 + 1)))
        ->toThrow(DocumentTooLarge::class, 'The content has too many parts. Shorten it and try again.');
});

it('accepts nesting at the limit and refuses one level more', function () {
    expect(Doc::cleaner()->clean(nestedToDepth(DocumentRules::MAX_DEPTH)))->not->toBeNull()
        ->and(fn () => Doc::cleaner()->clean(nestedToDepth(DocumentRules::MAX_DEPTH + 1)))
        ->toThrow(DocumentTooLarge::class, 'The content is nested too deeply. Use fewer levels and try again.');
});

it('does not count parts it removes towards the limits', function () {
    $unknown = ['type' => 'mystery', 'content' => [nestedToDepth(40)['content'][0]]];

    expect(Doc::cleaner()->clean(Doc::of(Doc::p('Kept'), $unknown)))->toBe(Doc::of(Doc::p('Kept')));
});

it('accepts a table at its limits and refuses one column or row more', function () {
    $table = fn (int $columns, int $rows): array => Doc::of(Doc::table(array_fill(0, $rows, array_fill(0, $columns, 'x'))));

    expect(Doc::cleaner()->clean($table(DocumentRules::MAX_TABLE_COLUMNS, 2)))->not->toBeNull()
        ->and(Doc::cleaner()->clean($table(1, DocumentRules::MAX_TABLE_ROWS)))->not->toBeNull()
        ->and(fn () => Doc::cleaner()->clean($table(DocumentRules::MAX_TABLE_COLUMNS + 1, 1)))
        ->toThrow(DocumentTooLarge::class, 'A table can have at most :max columns.')
        ->and(fn () => Doc::cleaner()->clean($table(1, DocumentRules::MAX_TABLE_ROWS + 1)))
        ->toThrow(DocumentTooLarge::class, 'A table can have at most :max rows.');
});

it('accepts a formula at the limit and refuses one character more', function () {
    $formula = fn (int $length): array => Doc::of(Doc::formula(str_repeat('x', $length), block: true));

    expect(Doc::cleaner()->clean($formula(DocumentRules::MAX_FORMULA_CHARACTERS)))->not->toBeNull()
        ->and(fn () => Doc::cleaner()->clean($formula(DocumentRules::MAX_FORMULA_CHARACTERS + 1)))
        ->toThrow(DocumentTooLarge::class, 'A formula can be at most :max characters.');
});

it('accepts alternative text at the limit and refuses one character more', function () {
    $image = fn (int $length): array => Doc::of(Doc::image(['alt' => str_repeat('ক', $length)]));

    expect(Doc::cleaner()->clean($image(DocumentRules::MAX_ALTERNATIVE_TEXT)))->not->toBeNull()
        ->and(fn () => Doc::cleaner()->clean($image(DocumentRules::MAX_ALTERNATIVE_TEXT + 1)))
        ->toThrow(DocumentTooLarge::class, 'Alternative text can be at most :max characters.');
});

it('states the limit with the refusal', function () {
    expect(DocumentTooLarge::characters()->replacements())->toBe(['max' => 100_000])
        ->and(DocumentTooLarge::tableColumns()->replacements())->toBe(['max' => 20])
        ->and(DocumentTooLarge::tableRows()->replacements())->toBe(['max' => 100])
        ->and(DocumentTooLarge::formula()->replacements())->toBe(['max' => 1_000])
        ->and(DocumentTooLarge::alternativeText()->replacements())->toBe(['max' => 300]);
});
