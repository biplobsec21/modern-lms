<?php

declare(strict_types=1);

namespace App\Domain\RichText;

/**
 * Reduces what was sent to a document that holds only allowed parts, marks
 * and attributes (CRS-21). It runs when a document is saved and again every
 * time one is shown.
 *
 *  - A part that is not allowed, or sits where it may not, goes with what it
 *    contains. A mark that is not allowed goes and its text stays.
 *  - Heading levels are brought into range; a link with a bad address loses
 *    the link; cells lose their spans.
 *  - A document over a limit is refused, never shortened.
 */
final class DocumentCleaner
{
    private int $parts = 0;

    private int $characters = 0;

    /** How many table cells the part being cleaned sits inside. */
    private int $cells = 0;

    /**
     * @param  list<string>  $languages  the codes a language mark may hold
     */
    public function __construct(private readonly array $languages) {}

    /**
     * @return array{type: string, content: list<array<string, mixed>>}|null null when nothing to read is left
     *
     * @throws InvalidDocument
     * @throws DocumentTooLarge
     */
    public function clean(mixed $input): ?array
    {
        if ($input === null) {
            return null;
        }

        if (! is_array($input) || ($input['type'] ?? null) !== DocumentSchema::DOCUMENT) {
            throw InvalidDocument::make();
        }

        $content = $input['content'] ?? [];

        if (! is_array($content) || ! array_is_list($content)) {
            throw InvalidDocument::make();
        }

        $this->parts = 0;
        $this->characters = 0;
        $this->cells = 0;

        $document = [
            'type' => DocumentSchema::DOCUMENT,
            'content' => $this->children($content, DocumentSchema::DOCUMENT, 2),
        ];

        return DocumentText::isBlank($document) ? null : $document;
    }

    /**
     * @param  array<array-key, mixed>  $nodes
     * @return list<array<string, mixed>>
     */
    private function children(array $nodes, string $parent, int $depth): array
    {
        $allowed = DocumentSchema::childrenOf($parent);
        $clean = [];

        foreach ($nodes as $node) {
            if (! is_array($node) || ! is_string($node['type'] ?? null) || ! in_array($node['type'], $allowed, true)) {
                continue;
            }

            // A table inside a table cannot be read by a screen reader,
            // however deep inside the cell it sits.
            if ($node['type'] === 'table' && $this->cells > 0) {
                continue;
            }

            if ($depth > DocumentRules::MAX_DEPTH) {
                throw DocumentTooLarge::depth();
            }

            $part = $this->part($node, $parent, $depth);

            if ($part === null) {
                continue;
            }

            if (++$this->parts > DocumentRules::MAX_PARTS) {
                throw DocumentTooLarge::parts();
            }

            $clean[] = $part;
        }

        return $clean;
    }

    /**
     * @param  array<array-key, mixed>  $node
     * @return array<string, mixed>|null
     */
    private function part(array $node, string $parent, int $depth): ?array
    {
        $type = (string) $node['type'];
        $attrs = is_array($node['attrs'] ?? null) ? $node['attrs'] : [];

        return match ($type) {
            'text' => $this->text($node, plain: $parent === 'codeBlock'),
            'hardBreak', 'horizontalRule' => ['type' => $type],
            'paragraph', 'codeBlock' => $this->holding($type, [], $node, $depth),
            'heading' => $this->holding($type, ['level' => $this->headingLevel($attrs['level'] ?? null)], $node, $depth),
            'bulletList', 'blockquote', 'listItem', 'tableRow' => $this->unlessEmpty($this->holding($type, [], $node, $depth)),
            'orderedList' => $this->unlessEmpty($this->holding($type, $this->listStart($attrs['start'] ?? null), $node, $depth)),
            'table' => $this->table($node, $depth),
            'tableCell', 'tableHeader' => $this->cell($type, $node, $depth),
            'image' => $this->image($attrs),
            'formula', 'formulaBlock' => $this->formula($type, $attrs),
            default => null,
        };
    }

    /**
     * A part with its cleaned children.
     *
     * @param  array<string, mixed>  $attrs
     * @param  array<array-key, mixed>  $node
     * @return array<string, mixed>
     */
    private function holding(string $type, array $attrs, array $node, int $depth): array
    {
        $content = is_array($node['content'] ?? null) ? $this->children($node['content'], $type, $depth + 1) : [];

        return [
            'type' => $type,
            ...($attrs === [] ? [] : ['attrs' => $attrs]),
            ...($content === [] ? [] : ['content' => $content]),
        ];
    }

    /**
     * @param  array<string, mixed>  $part
     * @return array<string, mixed>|null
     */
    private function unlessEmpty(array $part): ?array
    {
        return isset($part['content']) ? $part : null;
    }

    /**
     * @param  array<array-key, mixed>  $node
     * @return array<string, mixed>|null
     */
    private function text(array $node, bool $plain): ?array
    {
        if (! is_string($node['text'] ?? null)) {
            return null;
        }

        $text = str_replace("\0", '', $node['text']);

        if ($text === '') {
            return null;
        }

        $this->characters += mb_strlen($text);

        if ($this->characters > DocumentRules::MAX_CHARACTERS) {
            throw DocumentTooLarge::characters();
        }

        $marks = $plain || ! is_array($node['marks'] ?? null) ? [] : $this->marks($node['marks']);

        return ['type' => 'text', 'text' => $text, ...($marks === [] ? [] : ['marks' => $marks])];
    }

    /**
     * @param  array<array-key, mixed>  $marks
     * @return list<array<string, mixed>>
     */
    private function marks(array $marks): array
    {
        $clean = [];

        foreach ($marks as $mark) {
            $type = is_array($mark) ? ($mark['type'] ?? null) : null;

            if (! is_string($type) || ! in_array($type, DocumentSchema::MARKS, true) || isset($clean[$type])) {
                continue;
            }

            $attrs = is_array($mark['attrs'] ?? null) ? $mark['attrs'] : [];

            if ($type === 'link') {
                $href = is_string($attrs['href'] ?? null) ? trim($attrs['href']) : '';

                if (LinkAddress::isAllowedInDocument($href)) {
                    $clean[$type] = ['type' => $type, 'attrs' => ['href' => $href]];
                }
            } elseif ($type === 'language') {
                $code = is_string($attrs['code'] ?? null) ? strtolower($attrs['code']) : '';

                if (in_array($code, $this->languages, true)) {
                    $clean[$type] = ['type' => $type, 'attrs' => ['code' => $code]];
                }
            } else {
                $clean[$type] = ['type' => $type];
            }
        }

        return array_values($clean);
    }

    private function headingLevel(mixed $level): int
    {
        return max(DocumentSchema::MIN_HEADING, min(DocumentSchema::MAX_HEADING, is_numeric($level) ? (int) $level : DocumentSchema::MIN_HEADING));
    }

    /**
     * A numbered list keeps where it starts only when that is not 1.
     *
     * @return array<string, int>
     */
    private function listStart(mixed $start): array
    {
        $start = is_numeric($start) ? (int) $start : 1;

        return $start > 1 && $start <= DocumentRules::MAX_LIST_START ? ['start' => $start] : [];
    }

    /**
     * @param  array<array-key, mixed>  $node
     * @return array<string, mixed>|null
     */
    private function table(array $node, int $depth): ?array
    {
        $table = $this->unlessEmpty($this->holding('table', [], $node, $depth));

        if ($table === null) {
            return null;
        }

        /** @var list<array{content: list<mixed>}> $rows */
        $rows = $table['content'];

        if (count($rows) > DocumentRules::MAX_TABLE_ROWS) {
            throw DocumentTooLarge::tableRows();
        }

        foreach ($rows as $row) {
            if (count($row['content']) > DocumentRules::MAX_TABLE_COLUMNS) {
                throw DocumentTooLarge::tableColumns();
            }
        }

        return $table;
    }

    /**
     * A cell never spans, and an emptied cell keeps its place in the row.
     *
     * @param  array<array-key, mixed>  $node
     * @return array<string, mixed>
     */
    private function cell(string $type, array $node, int $depth): array
    {
        $this->cells++;

        try {
            $cell = $this->holding($type, [], $node, $depth);
        } finally {
            $this->cells--;
        }

        if (! isset($cell['content'])) {
            $this->parts++;
            $cell['content'] = [['type' => 'paragraph']];
        }

        return $cell;
    }

    /**
     * An image points to a stored file, never to an address (design
     * decision 5), and says what it shows or that it is decoration.
     *
     * @param  array<array-key, mixed>  $attrs
     * @return array<string, mixed>|null
     */
    private function image(array $attrs): ?array
    {
        $file = $attrs['file'] ?? null;

        if (! is_string($file) || preg_match(DocumentSchema::FILE_ID, $file) !== 1) {
            return null;
        }

        $decorative = ($attrs['decorative'] ?? false) === true;
        $alt = $decorative || ! is_string($attrs['alt'] ?? null) ? '' : trim(str_replace("\0", '', $attrs['alt']));

        if (mb_strlen($alt) > DocumentRules::MAX_ALTERNATIVE_TEXT) {
            throw DocumentTooLarge::alternativeText();
        }

        $clean = ['file' => strtoupper($file), 'alt' => $alt, 'decorative' => $decorative];

        foreach (['width', 'height'] as $side) {
            $value = $attrs[$side] ?? null;

            if (is_int($value) && $value >= 1 && $value <= DocumentRules::MAX_IMAGE_DIMENSION) {
                $clean[$side] = $value;
            }
        }

        return ['type' => 'image', 'attrs' => $clean];
    }

    /**
     * @param  array<array-key, mixed>  $attrs
     * @return array<string, mixed>|null
     */
    private function formula(string $type, array $attrs): ?array
    {
        if (! is_string($attrs['latex'] ?? null)) {
            return null;
        }

        $latex = trim(str_replace("\0", '', $attrs['latex']));

        if (mb_strlen($latex) > DocumentRules::MAX_FORMULA_CHARACTERS) {
            throw DocumentTooLarge::formula();
        }

        return ['type' => $type, 'attrs' => ['latex' => $latex]];
    }
}
