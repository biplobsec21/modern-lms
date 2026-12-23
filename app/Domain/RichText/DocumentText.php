<?php

declare(strict_types=1);

namespace App\Domain\RichText;

/**
 * A document as plain text, and plain text as a document.
 */
final class DocumentText
{
    /**
     * The text of a document, one line per paragraph, heading, list item or
     * table cell. A formula gives its source.
     *
     * @param  array<string, mixed>|null  $document
     */
    public static function of(?array $document): string
    {
        if ($document === null) {
            return '';
        }

        $lines = [];
        self::collect($document, $lines);

        return implode("\n", array_filter($lines, fn (string $line): bool => $line !== ''));
    }

    /**
     * Plain text as a document: one paragraph per line that holds text.
     *
     * @return array{type: string, content: list<array<string, mixed>>}|null
     */
    public static function fromPlainText(?string $text): ?array
    {
        $paragraphs = [];

        foreach (preg_split('/\R/u', (string) $text) ?: [] as $line) {
            $line = trim($line);

            if ($line !== '') {
                $paragraphs[] = ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $line]]];
            }
        }

        return $paragraphs === [] ? null : ['type' => DocumentSchema::DOCUMENT, 'content' => $paragraphs];
    }

    /**
     * Whether a document holds nothing to read: no text, image or formula.
     *
     * @param  array<string, mixed>|null  $document
     */
    public static function isBlank(?array $document): bool
    {
        foreach (DocumentWalk::parts($document) as ['part' => $part]) {
            $type = $part['type'] ?? null;

            if (in_array($type, ['image', 'formula', 'formulaBlock'], true)) {
                return false;
            }

            if ($type === 'text' && trim((string) ($part['text'] ?? '')) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * The text directly inside one part, without line breaks between its
     * inline pieces.
     *
     * @param  array<string, mixed>  $part
     */
    public static function inline(array $part): string
    {
        $text = '';

        foreach (DocumentWalk::parts($part) as ['part' => $child]) {
            $text .= match ($child['type'] ?? null) {
                'text' => (string) ($child['text'] ?? ''),
                'formula', 'formulaBlock' => (string) ($child['attrs']['latex'] ?? ''),
                'hardBreak' => ' ',
                default => '',
            };
        }

        return $text;
    }

    /**
     * @param  array<string, mixed>  $part
     * @param  list<string>  $lines
     */
    private static function collect(array $part, array &$lines): void
    {
        foreach ($part['content'] ?? [] as $child) {
            if (! is_array($child)) {
                continue;
            }

            $type = (string) ($child['type'] ?? '');

            if (in_array($type, ['paragraph', 'heading', 'codeBlock'], true)) {
                $lines[] = trim(self::line($child));
            } elseif ($type === 'formulaBlock') {
                $lines[] = trim((string) ($child['attrs']['latex'] ?? ''));
            } else {
                self::collect($child, $lines);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private static function line(array $block): string
    {
        $text = '';

        foreach ($block['content'] ?? [] as $child) {
            $text .= match ($child['type'] ?? null) {
                'text' => (string) ($child['text'] ?? ''),
                'formula' => (string) ($child['attrs']['latex'] ?? ''),
                'hardBreak' => "\n",
                default => '',
            };
        }

        return $text;
    }
}
