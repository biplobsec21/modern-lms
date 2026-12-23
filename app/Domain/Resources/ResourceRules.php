<?php

declare(strict_types=1);

namespace App\Domain\Resources;

use App\Domain\Courses\CourseRules;
use App\Domain\RichText\LinkAddress;
use App\Enums\ResourceKind;
use DateTimeImmutable;

/**
 * What a library resource must satisfy (RES-01, RES-02, RES-10), whoever
 * calls: the form requests check the same for field errors, and an Action
 * called without a request is still safe. Values arrive trimmed, with an
 * empty one as null.
 */
final class ResourceRules
{
    public const int MAX_TITLE = 200;

    public const int MAX_AUTHOR = 200;

    public const int MAX_DESCRIPTION = 2000;

    public const int MAX_AUDIENCE = 120;

    public const int MAX_RIGHTS_NOTE = 1000;

    public const int MAX_LABEL = 40;

    public const int MAX_IDENTIFIER = 60;

    public const int MAX_ADDRESS = 2000;

    public const int MAX_NOTE = 500;

    /**
     * The details that describe a resource whatever its version.
     *
     * @param  list<string>  $languages  the language keys the platform lists
     * @param  list<string>  $tags
     *
     * @throws InvalidResource
     */
    public static function details(
        ResourceKind $kind,
        string $title,
        ?string $author,
        ?string $description,
        ?string $language,
        array $languages,
        ?string $audience,
        ?string $rightsNote,
        array $tags,
    ): void {
        if ($title === '') {
            throw InvalidResource::titleMissing();
        }

        self::within('title', $title, self::MAX_TITLE);
        self::within('author', $author, self::MAX_AUTHOR);
        self::within('description', $description, self::MAX_DESCRIPTION);
        self::within('audience', $audience, self::MAX_AUDIENCE);
        self::within('rights_note', $rightsNote, self::MAX_RIGHTS_NOTE);

        if ($language !== null && ! in_array($language, $languages, true)) {
            throw InvalidResource::unknownLanguage();
        }

        if (count($tags) > CourseRules::MAX_TAGS) {
            throw InvalidResource::tooManyTags(CourseRules::MAX_TAGS);
        }

        foreach ($tags as $tag) {
            if (mb_strlen($tag) > CourseRules::MAX_TAG_LENGTH) {
                throw InvalidResource::tagTooLong(CourseRules::MAX_TAG_LENGTH);
            }
        }

        // Uploading a file gives no right to share it: say what the rights are (RES-10).
        if ($kind === ResourceKind::File && $rightsNote === null) {
            throw InvalidResource::rightsNoteMissing();
        }
    }

    /**
     * What one version holds. `$publishedOn` is a date as "Y-m-d".
     *
     * @throws InvalidResource
     */
    public static function version(ResourceKind $kind, ?string $label, ?string $publishedOn, ?string $identifier, ?string $address): void
    {
        self::within('label', $label, self::MAX_LABEL);
        self::within('identifier', $identifier, self::MAX_IDENTIFIER);

        if ($publishedOn !== null) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $publishedOn);

            if ($date === false || $date->format('Y-m-d') !== $publishedOn) {
                throw InvalidResource::dateInvalid();
            }
        }

        if ($kind === ResourceKind::Reference && $identifier === null) {
            throw InvalidResource::identifierMissing();
        }

        if ($kind === ResourceKind::Link && ($address === null || mb_strlen($address) > self::MAX_ADDRESS || ! LinkAddress::isWeb($address))) {
            throw InvalidResource::addressInvalid();
        }
    }

    /**
     * A version that supersedes another says what changed (RES-05).
     *
     * @throws InvalidResource
     */
    public static function note(?string $note): void
    {
        if ($note === null) {
            throw InvalidResource::noteMissing();
        }

        self::within('note', $note, self::MAX_NOTE);
    }

    private static function within(string $field, ?string $value, int $max): void
    {
        if ($value !== null && mb_strlen($value) > $max) {
            throw InvalidResource::tooLong($field, $max);
        }
    }
}
