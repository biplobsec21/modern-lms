<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\RichText;

use App\Domain\RichText\DocumentCleaner;

/**
 * Builders for rich-text documents in tests.
 */
final class Doc
{
    public const string FILE = '01JABCDEFGHJKMNPQRSTVWXYZ0';

    /**
     * @param  array<string, mixed>  ...$blocks
     * @return array<string, mixed>
     */
    public static function of(array ...$blocks): array
    {
        return ['type' => 'doc', 'content' => array_values($blocks)];
    }

    /**
     * @param  list<array<string, mixed>>  $marks
     * @return array<string, mixed>
     */
    public static function text(string $text, array $marks = []): array
    {
        return ['type' => 'text', 'text' => $text, ...($marks === [] ? [] : ['marks' => $marks])];
    }

    /**
     * @param  string|array<string, mixed>  ...$inline
     * @return array<string, mixed>
     */
    public static function p(string|array ...$inline): array
    {
        $content = array_map(fn (string|array $piece): array => is_string($piece) ? self::text($piece) : $piece, array_values($inline));

        return ['type' => 'paragraph', ...($content === [] ? [] : ['content' => $content])];
    }

    /**
     * @return array<string, mixed>
     */
    public static function heading(int $level, string $text = 'Heading'): array
    {
        return ['type' => 'heading', 'attrs' => ['level' => $level], ...($text === '' ? [] : ['content' => [self::text($text)]])];
    }

    /**
     * @return array<string, mixed>
     */
    public static function link(string $text, string $href): array
    {
        return self::text($text, [['type' => 'link', 'attrs' => ['href' => $href]]]);
    }

    /**
     * @param  array<string, mixed>  $attrs
     * @return array<string, mixed>
     */
    public static function image(array $attrs = []): array
    {
        return ['type' => 'image', 'attrs' => ['file' => self::FILE, 'alt' => 'A drill press', 'decorative' => false, ...$attrs]];
    }

    /**
     * @return array<string, mixed>
     */
    public static function formula(string $latex, bool $block = false): array
    {
        return ['type' => $block ? 'formulaBlock' : 'formula', 'attrs' => ['latex' => $latex]];
    }

    /**
     * A table of the given rows; a row is a list of cell texts, and the
     * first row is header cells when asked.
     *
     * @param  list<list<string>>  $rows
     * @return array<string, mixed>
     */
    public static function table(array $rows, bool $header = true): array
    {
        return ['type' => 'table', 'content' => array_map(
            fn (array $row, int $index): array => ['type' => 'tableRow', 'content' => array_map(
                fn (string $cell): array => ['type' => $header && $index === 0 ? 'tableHeader' : 'tableCell', 'content' => [self::p($cell)]],
                $row,
            )],
            $rows,
            array_keys($rows),
        )];
    }

    /**
     * @param  array<string, mixed>  ...$items  each item's blocks
     * @return array<string, mixed>
     */
    public static function bullets(array ...$items): array
    {
        return ['type' => 'bulletList', 'content' => array_map(
            fn (array $block): array => ['type' => 'listItem', 'content' => [$block]],
            array_values($items),
        )];
    }

    public static function cleaner(): DocumentCleaner
    {
        return new DocumentCleaner(['en', 'bn', 'ar']);
    }
}
