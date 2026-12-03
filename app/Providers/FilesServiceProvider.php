<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Files\AssertFileScannerIsSafe;
use App\Support\Files\Scanning\ClamAvScanner;
use App\Support\Files\Scanning\FileScanner;
use App\Support\Files\Scanning\LocalFileScanner;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

/**
 * Stored files (RES-06 to RES-09, SEC-08): the malware scanner driver and the
 * guard that keeps the local stand-in out of production.
 */
class FilesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FileScanner::class, function (): FileScanner {
            $driver = config('lms.files.scanner');

            return match ($driver) {
                'clamav' => new ClamAvScanner(
                    socket: is_string($socket = config('lms.files.clamav.socket')) ? $socket : null,
                    host: (string) config('lms.files.clamav.host'),
                    port: (int) config('lms.files.clamav.port'),
                    timeout: (int) config('lms.files.clamav.timeout'),
                ),
                'local' => new LocalFileScanner,
                default => throw new InvalidArgumentException(sprintf(
                    'Unsupported file scanner [%s].',
                    is_string($driver) ? $driver : get_debug_type($driver),
                )),
            };
        });
    }

    /**
     * Refuse to start in production unless uploads are scanned with ClamAV.
     */
    public function boot(): void
    {
        (new AssertFileScannerIsSafe)($this->app->environment(), config('lms.files.scanner'));
    }
}
