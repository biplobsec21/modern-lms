<?php

declare(strict_types=1);

namespace App\Domain\RichText;

/**
 * The stored files a document's images refer to.
 */
final class DocumentImages
{
    /**
     * File identifiers in reading order, each once.
     *
     * @param  array<string, mixed>|null  $document
     * @return list<string>
     */
    public static function ids(?array $document): array
    {
        $ids = [];

        foreach (self::parts($document) as $image) {
            $ids[$image['file']] = true;
        }

        return array_map(strval(...), array_keys($ids));
    }

    /**
     * Each image part with its path.
     *
     * @param  array<string, mixed>|null  $document
     * @return list<array{path: list<int>, file: string, alt: string}>
     */
    public static function parts(?array $document): array
    {
        $images = [];

        foreach (DocumentWalk::parts($document) as ['path' => $path, 'part' => $part]) {
            if (($part['type'] ?? null) === 'image' && is_string($part['attrs']['file'] ?? null)) {
                $images[] = [
                    'path' => $path,
                    'file' => strtoupper($part['attrs']['file']),
                    'alt' => (string) ($part['attrs']['alt'] ?? ''),
                ];
            }
        }

        return $images;
    }
}
