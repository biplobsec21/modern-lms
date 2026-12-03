<?php

declare(strict_types=1);

namespace App\Support\Audit;

/**
 * The last link of one audit chain, as locked while an entry is written.
 */
final readonly class ChainHead
{
    public function __construct(
        public int $sequence,
        public string $hash,
    ) {}
}
