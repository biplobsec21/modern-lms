<?php

declare(strict_types=1);

namespace App\Domain\RichText;

/**
 * The limits of a rich-text document. A document over a limit is refused,
 * never shortened.
 */
final class DocumentRules
{
    public const int MAX_CHARACTERS = 100_000;

    public const int MAX_PARTS = 3_000;

    public const int MAX_DEPTH = 20;

    public const int MAX_TABLE_COLUMNS = 20;

    public const int MAX_TABLE_ROWS = 100;

    public const int MAX_FORMULA_CHARACTERS = 1_000;

    public const int MAX_ALTERNATIVE_TEXT = 300;

    public const int MAX_IMAGE_DIMENSION = 10_000;

    public const int MAX_LIST_START = 9_999;
}
