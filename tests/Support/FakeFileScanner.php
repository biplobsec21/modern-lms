<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Files\Scanning\FileScanner;
use App\Support\Files\Scanning\ScannerUnavailable;
use App\Support\Files\Scanning\ScanResult;

/**
 * A scanner whose answers a test queues. With nothing queued it reports
 * clean. Records the bytes it was given, to show what was scanned.
 */
final class FakeFileScanner implements FileScanner
{
    /** @var list<ScanResult|ScannerUnavailable> */
    private array $queue = [];

    /** @var list<string> */
    public array $scanned = [];

    public static function install(): self
    {
        $fake = new self;
        app()->instance(FileScanner::class, $fake);

        return $fake;
    }

    public function reportsClean(): self
    {
        $this->queue[] = ScanResult::clean();

        return $this;
    }

    public function reportsInfected(string $signature = 'Win.Test.Fake-1'): self
    {
        $this->queue[] = ScanResult::infected($signature);

        return $this;
    }

    public function isUnavailable(int $times = 1): self
    {
        for ($i = 0; $i < $times; $i++) {
            $this->queue[] = new ScannerUnavailable('The fake scanner is down.');
        }

        return $this;
    }

    public function scan(string $path): ScanResult
    {
        $this->scanned[] = (string) file_get_contents($path);
        $next = array_shift($this->queue) ?? ScanResult::clean();

        if ($next instanceof ScannerUnavailable) {
            throw $next;
        }

        return $next;
    }
}
