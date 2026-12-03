<?php

declare(strict_types=1);

namespace App\Support\Files\Scanning;

/**
 * The development and test stand-in: a file is infected only when it holds
 * the standard EICAR antivirus test string. Never used in production
 * (AssertFileScannerIsSafe).
 */
final class LocalFileScanner implements FileScanner
{
    public const string EICAR = 'X5O!P%@AP[4\PZX54(P^)7CC)7}$EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*';

    public const string SIGNATURE = 'Eicar-Test-Signature';

    private const int CHUNK = 1024 * 1024;

    public function scan(string $path): ScanResult
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            throw new ScannerUnavailable('The file to scan could not be opened.');
        }

        try {
            $tail = '';

            while (! feof($handle)) {
                $chunk = fread($handle, self::CHUNK);

                if ($chunk === false) {
                    throw new ScannerUnavailable('The file to scan could not be read.');
                }

                if (str_contains($tail.$chunk, self::EICAR)) {
                    return ScanResult::infected(self::SIGNATURE);
                }

                // Keep enough of the end to find the string across chunks.
                $tail = substr($tail.$chunk, -strlen(self::EICAR));
            }

            return ScanResult::clean();
        } finally {
            fclose($handle);
        }
    }
}
