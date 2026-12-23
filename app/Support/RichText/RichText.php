<?php

declare(strict_types=1);

namespace App\Support\RichText;

use App\Domain\RichText\AccessibilityCheck;
use App\Domain\RichText\DocumentCleaner;
use App\Domain\RichText\DocumentTooLarge;
use App\Domain\RichText\InvalidDocument;
use App\Domain\RichText\Issue;

/**
 * The rich-text rules with this installation's settings: which languages a
 * language mark may name and which link texts count as generic. Anything
 * that stores or shows rich text goes through here (CRS-21, A11Y-09).
 */
final class RichText
{
    /**
     * A document that holds only what is allowed, or null when nothing to
     * read is left. Call it before storing and again before showing.
     *
     * @return array{type: string, content: list<array<string, mixed>>}|null
     *
     * @throws InvalidDocument
     * @throws DocumentTooLarge
     */
    public static function clean(mixed $input): ?array
    {
        return self::cleaner()->clean($input);
    }

    /**
     * The accessibility problems of a cleaned document.
     *
     * @param  array<string, mixed>|null  $document
     * @return list<Issue>
     */
    public static function check(?array $document): array
    {
        /** @var list<string> $phrases */
        $phrases = array_values((array) config('lms.rich_text.generic_link_phrases'));

        return (new AccessibilityCheck($phrases))->run($document);
    }

    /**
     * Issues as the page receives them, with the message in the reader's
     * language.
     *
     * @param  list<Issue>  $issues
     * @return list<array{code: string, message: string, path: list<int>, excerpt: string}>
     */
    public static function report(array $issues): array
    {
        return array_map(fn (Issue $issue): array => [
            'code' => $issue->code,
            'message' => (string) __($issue->message()),
            'path' => $issue->path,
            'excerpt' => $issue->excerpt,
        ], $issues);
    }

    private static function cleaner(): DocumentCleaner
    {
        return new DocumentCleaner(array_map(strval(...), array_keys((array) config('lms.course_languages'))));
    }
}
