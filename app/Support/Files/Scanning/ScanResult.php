<?php

declare(strict_types=1);

namespace App\Support\Files\Scanning;

final readonly class ScanResult
{
    private function __construct(
        public bool $infected,
        public ?string $signature,
    ) {}

    public static function clean(): self
    {
        return new self(false, null);
    }

    public static function infected(string $signature): self
    {
        return new self(true, mb_substr(trim($signature), 0, 200) ?: 'Unknown');
    }
}
