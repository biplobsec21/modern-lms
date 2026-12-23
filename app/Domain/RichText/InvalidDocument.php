<?php

declare(strict_types=1);

namespace App\Domain\RichText;

use App\Domain\DomainException;

/**
 * What was sent where a rich-text document is expected is not one.
 */
final class InvalidDocument extends DomainException
{
    public static function make(): self
    {
        return new self('The content could not be read. Reload the page and try again.');
    }
}
