<?php

declare(strict_types=1);

namespace App\Domain\Resources;

use App\Domain\DomainException;

/**
 * A library resource that breaks one of its rules (RES-01, RES-02, RES-10).
 * Each refusal names the form field it belongs to.
 */
final class InvalidResource extends DomainException
{
    public const string TITLE = 'Give the resource a title.';

    public const string TOO_LONG = 'This may not be longer than :max characters.';

    public const string LANGUAGE = 'Choose a language from the list.';

    public const string TOO_MANY_TAGS = 'A resource can have at most :max tags.';

    public const string TAG_TOO_LONG = 'A tag may not be longer than :max characters.';

    public const string RIGHTS_NOTE = 'Say what the rights to this file are, for example who wrote it or how your organization may use it.';

    public const string IDENTIFIER = 'A catalog reference needs its ISBN or catalog number.';

    public const string ADDRESS = 'Enter a web address that starts with http:// or https://.';

    public const string FILE = 'Choose a file to upload.';

    public const string DATE = 'Enter the publication date as a date.';

    public const string NOTE = 'Say what changed in this version.';

    /**
     * The form field the refusal belongs to.
     */
    public function field(): string
    {
        return match ($this->getMessage()) {
            self::TITLE => 'title',
            self::TOO_LONG => (string) ($this->replacements()['field'] ?? 'title'),
            self::LANGUAGE => 'language',
            self::TOO_MANY_TAGS, self::TAG_TOO_LONG => 'tags',
            self::RIGHTS_NOTE => 'rights_note',
            self::IDENTIFIER => 'identifier',
            self::ADDRESS => 'url',
            self::FILE => 'file',
            self::DATE => 'published_on',
            self::NOTE => 'note',
            default => 'title',
        };
    }

    public static function titleMissing(): self
    {
        return new self(self::TITLE);
    }

    public static function tooLong(string $field, int $max): self
    {
        return new self(self::TOO_LONG, ['field' => $field, 'max' => $max]);
    }

    public static function unknownLanguage(): self
    {
        return new self(self::LANGUAGE);
    }

    public static function tooManyTags(int $max): self
    {
        return new self(self::TOO_MANY_TAGS, ['max' => $max]);
    }

    public static function tagTooLong(int $max): self
    {
        return new self(self::TAG_TOO_LONG, ['max' => $max]);
    }

    public static function rightsNoteMissing(): self
    {
        return new self(self::RIGHTS_NOTE);
    }

    public static function identifierMissing(): self
    {
        return new self(self::IDENTIFIER);
    }

    public static function addressInvalid(): self
    {
        return new self(self::ADDRESS);
    }

    public static function fileMissing(): self
    {
        return new self(self::FILE);
    }

    public static function dateInvalid(): self
    {
        return new self(self::DATE);
    }

    public static function noteMissing(): self
    {
        return new self(self::NOTE);
    }
}
