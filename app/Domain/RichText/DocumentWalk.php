<?php

declare(strict_types=1);

namespace App\Domain\RichText;

use Generator;

/**
 * Visits every part of a cleaned document in reading order.
 */
final class DocumentWalk
{
    /**
     * Each part with its path: the index to follow at every level, from the
     * document down.
     *
     * @param  array<string, mixed>|null  $document
     * @return Generator<int, array{path: list<int>, part: array<string, mixed>}>
     */
    public static function parts(?array $document): Generator
    {
        if ($document === null) {
            return;
        }

        yield from self::below($document, []);
    }

    /**
     * @param  array<string, mixed>  $part
     * @param  list<int>  $path
     * @return Generator<int, array{path: list<int>, part: array<string, mixed>}>
     */
    private static function below(array $part, array $path): Generator
    {
        $children = $part['content'] ?? [];

        if (! is_array($children)) {
            return;
        }

        foreach (array_values($children) as $index => $child) {
            if (! is_array($child)) {
                continue;
            }

            $childPath = [...$path, $index];

            yield ['path' => $childPath, 'part' => $child];
            yield from self::below($child, $childPath);
        }
    }
}
