<?php

declare(strict_types=1);

namespace App\Domain\Files;

use RuntimeException;

/**
 * An upload that breaks the upload checks (RES-06, RES-09, SEC-08). Shown to
 * the person as a field error; nothing is stored.
 */
final class UploadRefused extends RuntimeException
{
    public const string EMPTY = 'empty';

    public const string TOO_LARGE = 'too_large';

    public const string TYPE_REFUSED = 'type_refused';

    public const string TYPE_NOT_ALLOWED = 'type_not_allowed';

    public const string NAME_MISMATCH = 'name_mismatch';

    public const string DOCUMENT_MACROS = 'document_macros';

    public const string DOCUMENT_UNREADABLE = 'document_unreadable';

    public const string DOCUMENT_EXPANDS = 'document_expands';

    /**
     * @param  array<string, string>  $replace
     */
    private function __construct(public readonly string $reason, string $message, public readonly array $replace = [])
    {
        parent::__construct($message);
    }

    public static function empty(): self
    {
        return new self(self::EMPTY, 'The file is empty.');
    }

    public static function tooLarge(int $maxBytes): self
    {
        return new self(self::TOO_LARGE, 'The file may not be larger than :size.', ['size' => self::readableSize($maxBytes)]);
    }

    public static function typeRefused(): self
    {
        return new self(self::TYPE_REFUSED, 'This type of file is not accepted.');
    }

    public static function typeNotAllowed(FilePurpose $purpose): self
    {
        return new self(self::TYPE_NOT_ALLOWED, 'Upload a file of type :types.', ['types' => $purpose->typesLabel()]);
    }

    public static function nameMismatch(): self
    {
        return new self(self::NAME_MISMATCH, 'The file name does not match what the file contains.');
    }

    /**
     * An office document that is refused for what it contains (SEC-08).
     *
     * @param  OfficeDocument::MACROS|OfficeDocument::UNREADABLE|OfficeDocument::EXPANDS  $problem
     */
    public static function document(string $problem): self
    {
        return match ($problem) {
            OfficeDocument::MACROS => new self(self::DOCUMENT_MACROS, 'This document contains macros or ActiveX controls, which are not accepted. Save it without them, or as a PDF.'),
            OfficeDocument::UNREADABLE => new self(self::DOCUMENT_UNREADABLE, 'This file is not a readable Word, Excel or PowerPoint document of the kind its name says.'),
            OfficeDocument::EXPANDS => new self(self::DOCUMENT_EXPANDS, 'This document is too large once it is opened.'),
        };
    }

    /**
     * The message in the given language, for a field error.
     */
    public function translated(?string $locale = null): string
    {
        return __($this->getMessage(), $this->replace, $locale);
    }

    private static function readableSize(int $bytes): string
    {
        return $bytes >= 1024 * 1024
            ? rtrim(rtrim(number_format($bytes / (1024 * 1024), 1), '0'), '.').' MB'
            : (int) ceil($bytes / 1024).' KB';
    }
}
