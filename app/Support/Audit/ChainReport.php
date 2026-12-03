<?php

declare(strict_types=1);

namespace App\Support\Audit;

/**
 * The result of checking one audit history (AUD-07).
 */
final readonly class ChainReport
{
    public function __construct(
        public string $chain,
        public bool $intact,
        public int $entries,
        public int $headSequence,
        public string $headHash,
        public ?int $brokenAt = null,
        public ?string $problem = null,
    ) {}

    public static function intact(string $chain, int $entries, int $headSequence, string $headHash): self
    {
        return new self($chain, true, $entries, $headSequence, $headHash);
    }

    public static function broken(string $chain, int $entries, int $headSequence, string $headHash, int $brokenAt, string $problem): self
    {
        return new self($chain, false, $entries, $headSequence, $headHash, $brokenAt, $problem);
    }
}
