<?php

declare(strict_types=1);

namespace App\Domain\Audit;

use App\Domain\DomainException;

class AuditExportTooLarge extends DomainException
{
    public static function matches(int $count, int $max): self
    {
        return new self('Narrow the filters: :count entries match, and an export holds at most :max.', [
            'count' => number_format($count),
            'max' => number_format($max),
        ]);
    }
}
