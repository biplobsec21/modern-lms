<?php

declare(strict_types=1);

namespace App\Domain\Files;

/**
 * What the upload checks found: the extension (lower case) and the media type
 * detected from the content.
 */
final readonly class DetectedFile
{
    public function __construct(
        public string $extension,
        public string $mimeType,
        public int $size,
    ) {}
}
