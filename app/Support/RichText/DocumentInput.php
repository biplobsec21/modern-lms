<?php

declare(strict_types=1);

namespace App\Support\RichText;

/**
 * Reads a rich-text document from a request. A form sends it as the text of
 * a JSON document; a JSON request sends the document itself.
 */
final class DocumentInput
{
    /** Deeper than any allowed document, shallow enough to refuse abuse early. */
    private const int DEPTH = 64;

    /**
     * The document as an array, null when nothing was sent, or the input
     * unchanged when it cannot be read, so that validation refuses it.
     */
    public static function decode(mixed $input): mixed
    {
        if (! is_string($input)) {
            return $input;
        }

        if (trim($input) === '') {
            return null;
        }

        $decoded = json_decode($input, true, self::DEPTH);

        return is_array($decoded) ? $decoded : $input;
    }
}
