<?php

declare(strict_types=1);

namespace App\Domain\RichText;

/**
 * The accessibility check on a cleaned document (A11Y-09). It reports, in
 * reading order:
 *
 *  - an image with neither alternative text nor a decorative mark, and
 *    alternative text that is a file name;
 *  - a link whose text is empty, is an address, or is a generic phrase;
 *  - a heading with no text, and a heading that skips a level;
 *  - a table with no header cell;
 *  - a formula with no source or with braces that do not match.
 *
 * It never refuses anything: the report is advice to the author.
 */
final class AccessibilityCheck
{
    private const int EXCERPT = 60;

    /** @var list<string> */
    private readonly array $genericPhrases;

    /**
     * @param  list<string>  $genericPhrases  link texts that say nothing about the destination
     */
    public function __construct(array $genericPhrases)
    {
        $this->genericPhrases = array_map(self::normalize(...), $genericPhrases);
    }

    /**
     * @param  array<string, mixed>|null  $document
     * @return list<Issue>
     */
    public function run(?array $document): array
    {
        $issues = [];
        $lastHeading = DocumentSchema::MIN_HEADING - 1;

        foreach (DocumentWalk::parts($document) as ['path' => $path, 'part' => $part]) {
            $attrs = is_array($part['attrs'] ?? null) ? $part['attrs'] : [];

            switch ($part['type'] ?? null) {
                case 'image':
                    $issue = $this->image($path, $attrs);
                    break;
                case 'heading':
                    $issue = $this->heading($path, $part, (int) ($attrs['level'] ?? DocumentSchema::MIN_HEADING), $lastHeading);
                    break;
                case 'table':
                    $issue = $this->hasHeaderCell($part) ? null : new Issue(Issue::TABLE_HEADERS_MISSING, $path, self::excerpt(DocumentText::inline($part)));
                    break;
                case 'formula':
                case 'formulaBlock':
                    $latex = (string) ($attrs['latex'] ?? '');
                    $issue = self::isReadableLatex($latex) ? null : new Issue(Issue::FORMULA_UNREADABLE, $path, self::excerpt($latex));
                    break;
                case 'paragraph':
                    array_push($issues, ...$this->links($path, $part));
                    $issue = null;
                    break;
                default:
                    $issue = null;
            }

            if ($issue !== null) {
                $issues[] = $issue;
            }
        }

        return $issues;
    }

    /**
     * Whether LaTeX has source and its braces match. Whether it parses is
     * only known in the browser, which renders it.
     */
    public static function isReadableLatex(string $latex): bool
    {
        if (trim($latex) === '') {
            return false;
        }

        $open = 0;
        $length = strlen($latex);

        for ($i = 0; $i < $length; $i++) {
            if ($latex[$i] === '\\') {
                $i++;
            } elseif ($latex[$i] === '{') {
                $open++;
            } elseif ($latex[$i] === '}' && --$open < 0) {
                return false;
            }
        }

        return $open === 0;
    }

    /**
     * @param  list<int>  $path
     * @param  array<array-key, mixed>  $attrs
     */
    private function image(array $path, array $attrs): ?Issue
    {
        if (($attrs['decorative'] ?? false) === true) {
            return null;
        }

        $alt = trim((string) ($attrs['alt'] ?? ''));

        if ($alt === '') {
            return new Issue(Issue::IMAGE_ALT_MISSING, $path);
        }

        $isFileName = preg_match('/\.(png|jpe?g|webp|gif|bmp|svg|heic|tiff?)$/i', $alt) === 1
            || preg_match('/^(img|image|dsc|pic|photo|screenshot)[-_ ]?\d+$/i', $alt) === 1;

        return $isFileName ? new Issue(Issue::IMAGE_ALT_FILE_NAME, $path, self::excerpt($alt)) : null;
    }

    /**
     * @param  list<int>  $path
     * @param  array<string, mixed>  $part
     */
    private function heading(array $path, array $part, int $level, int &$lastHeading): ?Issue
    {
        $text = trim(DocumentText::inline($part));
        $previous = $lastHeading;
        $lastHeading = $level;

        if ($text === '') {
            return new Issue(Issue::HEADING_EMPTY, $path);
        }

        return $level > $previous + 1 ? new Issue(Issue::HEADING_SKIPPED, $path, self::excerpt($text)) : null;
    }

    /**
     * @param  array<string, mixed>  $table
     */
    private function hasHeaderCell(array $table): bool
    {
        foreach (DocumentWalk::parts($table) as ['part' => $part]) {
            if (($part['type'] ?? null) === 'tableHeader') {
                return true;
            }
        }

        return false;
    }

    /**
     * The links of one paragraph. Neighbouring pieces of text with the same
     * address are one link, however they are formatted.
     *
     * @param  list<int>  $path
     * @param  array<string, mixed>  $paragraph
     * @return list<Issue>
     */
    private function links(array $path, array $paragraph): array
    {
        $links = [];
        $current = null;

        foreach (array_values(is_array($paragraph['content'] ?? null) ? $paragraph['content'] : []) as $index => $child) {
            $href = self::hrefOf($child);

            if ($href === null) {
                $current = null;

                continue;
            }

            if ($current === null || $links[$current]['href'] !== $href) {
                $links[] = ['href' => $href, 'text' => '', 'path' => [...$path, $index]];
                $current = array_key_last($links);
            }

            $links[$current]['text'] .= (string) ($child['text'] ?? '');
        }

        $issues = [];

        foreach ($links as $link) {
            $code = $this->linkProblem($link['href'], trim($link['text']));

            if ($code !== null) {
                $issues[] = new Issue($code, $link['path'], self::excerpt($link['text']));
            }
        }

        return $issues;
    }

    private function linkProblem(string $href, string $text): ?string
    {
        if ($text === '') {
            return Issue::LINK_TEXT_EMPTY;
        }

        if (LinkAddress::isWeb($href) && ($text === $href || preg_match('#^(https?://|www\.)\S+$#i', $text) === 1)) {
            return Issue::LINK_TEXT_ADDRESS;
        }

        return in_array(self::normalize($text), $this->genericPhrases, true) ? Issue::LINK_TEXT_GENERIC : null;
    }

    private static function hrefOf(mixed $child): ?string
    {
        if (! is_array($child) || ($child['type'] ?? null) !== 'text') {
            return null;
        }

        foreach (is_array($child['marks'] ?? null) ? $child['marks'] : [] as $mark) {
            if (is_array($mark) && ($mark['type'] ?? null) === 'link' && is_string($mark['attrs']['href'] ?? null)) {
                return $mark['attrs']['href'];
            }
        }

        return null;
    }

    private static function normalize(string $text): string
    {
        $text = (string) preg_replace('/[\p{P}\p{S}]+/u', ' ', mb_strtolower($text));

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private static function excerpt(string $text): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return mb_strlen($text) > self::EXCERPT ? mb_substr($text, 0, self::EXCERPT - 1).'…' : $text;
    }
}
