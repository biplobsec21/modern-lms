<?php

declare(strict_types=1);

namespace App\Domain\RichText;

use App\Domain\DomainException;

/**
 * A rich-text document is over one of its limits.
 */
final class DocumentTooLarge extends DomainException
{
    public static function characters(): self
    {
        return new self('The text can be at most :max characters.', ['max' => DocumentRules::MAX_CHARACTERS]);
    }

    public static function parts(): self
    {
        return new self('The content has too many parts. Shorten it and try again.');
    }

    public static function depth(): self
    {
        return new self('The content is nested too deeply. Use fewer levels and try again.');
    }

    public static function tableColumns(): self
    {
        return new self('A table can have at most :max columns.', ['max' => DocumentRules::MAX_TABLE_COLUMNS]);
    }

    public static function tableRows(): self
    {
        return new self('A table can have at most :max rows.', ['max' => DocumentRules::MAX_TABLE_ROWS]);
    }

    public static function formula(): self
    {
        return new self('A formula can be at most :max characters.', ['max' => DocumentRules::MAX_FORMULA_CHARACTERS]);
    }

    public static function alternativeText(): self
    {
        return new self('Alternative text can be at most :max characters.', ['max' => DocumentRules::MAX_ALTERNATIVE_TEXT]);
    }
}
