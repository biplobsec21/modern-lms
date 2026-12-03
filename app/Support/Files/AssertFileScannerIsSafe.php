<?php

declare(strict_types=1);

namespace App\Support\Files;

use RuntimeException;

/**
 * Boot guard: production scans uploads with ClamAV (SEC-08). The local
 * stand-in only knows the EICAR test string, so the application refuses to
 * start rather than let real files through unscanned.
 */
final readonly class AssertFileScannerIsSafe
{
    public function __invoke(string $environment, mixed $driver): void
    {
        if ($environment !== 'production' || $driver === 'clamav') {
            return;
        }

        throw new RuntimeException(sprintf(
            'Uploads must be scanned with ClamAV in production. Set FILE_SCANNER=clamav (it is [%s]).',
            is_string($driver) ? $driver : get_debug_type($driver),
        ));
    }
}
