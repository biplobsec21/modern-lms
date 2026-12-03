<?php

declare(strict_types=1);

namespace App\Support\Files\Scanning;

/**
 * A malware scanner (SEC-08). Deployed environments use ClamAV; development
 * and tests use the local stand-in, which only knows the EICAR test string.
 */
interface FileScanner
{
    /**
     * Scan a local file.
     *
     * @throws ScannerUnavailable when the scanner cannot give an answer; the
     *                            file must then stay in quarantine
     */
    public function scan(string $path): ScanResult;
}
