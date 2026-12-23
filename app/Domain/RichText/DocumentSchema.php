<?php

declare(strict_types=1);

namespace App\Domain\RichText;

/**
 * What a rich-text document may contain (CRS-21): the part types, where
 * each may sit, and the marks text may carry. Everything else is removed by
 * the cleaner. The editor's extensions describe the same list in the
 * browser; tests/Fixtures/RichText/every-part.json keeps the two in step.
 */
final class DocumentSchema
{
    public const string DOCUMENT = 'doc';

    /** Parts that stand on their own line. */
    public const array BLOCKS = [
        'paragraph', 'heading', 'bulletList', 'orderedList', 'blockquote',
        'codeBlock', 'horizontalRule', 'table', 'image', 'formulaBlock',
    ];

    /** Parts that sit inside a line of text. */
    public const array INLINE = ['text', 'hardBreak', 'formula'];

    public const array MARKS = ['bold', 'italic', 'code', 'subscript', 'superscript', 'link', 'language'];

    public const int MIN_HEADING = 2;

    public const int MAX_HEADING = 4;

    /** A stored file's public identifier, as an image part holds it. */
    public const string FILE_ID = '/^[0-9A-HJKMNP-TV-Z]{26}$/i';

    /**
     * The part types allowed directly inside a part. A type that is not a
     * key here holds nothing.
     *
     * @return list<string>
     */
    public static function childrenOf(string $type): array
    {
        return match ($type) {
            self::DOCUMENT, 'blockquote', 'listItem' => self::BLOCKS,
            // No table directly in a cell; the cleaner also refuses one
            // deeper inside a cell, which this list cannot express.
            'tableCell', 'tableHeader' => array_values(array_diff(self::BLOCKS, ['table'])),
            'paragraph', 'heading' => self::INLINE,
            'bulletList', 'orderedList' => ['listItem'],
            'table' => ['tableRow'],
            'tableRow' => ['tableCell', 'tableHeader'],
            'codeBlock' => ['text'],
            default => [],
        };
    }
}
