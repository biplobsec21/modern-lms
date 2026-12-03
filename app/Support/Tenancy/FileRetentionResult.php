<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

final readonly class FileRetentionResult
{
    public function __construct(
        public int $unusedDeleted,
        public int $unfinishedRejected,
        public int $refusedDeleted,
    ) {}
}
