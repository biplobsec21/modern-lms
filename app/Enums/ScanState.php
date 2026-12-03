<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where a stored file is in its background check (RES-09, SEC-08). Only a
 * clean file is ever served.
 */
enum ScanState: string
{
    case Pending = 'pending';
    case Clean = 'clean';
    case Infected = 'infected';
    case Rejected = 'rejected';

    /**
     * Infected and rejected files have lost their bytes and stay refused.
     */
    public function isRefused(): bool
    {
        return $this === self::Infected || $this === self::Rejected;
    }
}
