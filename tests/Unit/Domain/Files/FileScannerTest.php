<?php

declare(strict_types=1);

use App\Support\Files\AssertFileScannerIsSafe;
use App\Support\Files\Scanning\ClamAvScanner;
use App\Support\Files\Scanning\FileScanner;
use App\Support\Files\Scanning\LocalFileScanner;
use App\Support\Files\Scanning\ScannerUnavailable;
use Tests\Support\FileSamples;
use Tests\TestCase;

/*
 * Malware scanning (SEC-08): the local stand-in, the ClamAV driver's INSTREAM
 * protocol, and the guard that keeps the stand-in out of production.
 */

uses(TestCase::class);

describe('local stand-in', function () {
    it('flags only the EICAR test string', function () {
        $scanner = new LocalFileScanner;

        $infected = $scanner->scan(FileSamples::temporary(FileSamples::png().FileSamples::EICAR));
        $clean = $scanner->scan(FileSamples::temporary(FileSamples::png()));

        expect($infected->infected)->toBeTrue()
            ->and($infected->signature)->toBe(LocalFileScanner::SIGNATURE)
            ->and($clean->infected)->toBeFalse();
    });

    it('finds the string across its read chunks', function () {
        $bytes = str_repeat('a', 1024 * 1024 - 10).FileSamples::EICAR;

        expect((new LocalFileScanner)->scan(FileSamples::temporary($bytes))->infected)->toBeTrue();
    });

    it('is the scanner bound outside production by default', function () {
        expect(app(FileScanner::class))->toBeInstanceOf(LocalFileScanner::class);
    });
});

describe('ClamAV driver', function () {
    /**
     * A scanner talking to one end of a socket pair, with clamd's reply
     * already waiting on the other end.
     *
     * @return array{ClamAvScanner, resource}
     */
    function clamd(?string $reply, int $timeout = 2): array
    {
        [$client, $server] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);

        if ($reply !== null) {
            fwrite($server, $reply);
        }

        return [new ClamAvScanner(null, '127.0.0.1', 3310, $timeout, fn () => $client), $server];
    }

    it('streams the file with INSTREAM and reads a clean answer', function () {
        [$scanner, $server] = clamd("stream: OK\0");
        $bytes = FileSamples::png();

        expect($scanner->scan(FileSamples::temporary($bytes))->infected)->toBeFalse();

        $sent = stream_get_contents($server);
        expect($sent)->toBe("zINSTREAM\0".pack('N', strlen($bytes)).$bytes.pack('N', 0));
    });

    it('reports the detection name of an infected file', function () {
        [$scanner, $server] = clamd("stream: Win.Test.EICAR_HDB-1 FOUND\0");

        $result = $scanner->scan(FileSamples::temporary(FileSamples::EICAR));

        expect($result->infected)->toBeTrue()->and($result->signature)->toBe('Win.Test.EICAR_HDB-1');
    });

    it('treats an error reply as unavailable', function () {
        [$scanner, $server] = clamd("INSTREAM size limit exceeded. ERROR\0");

        expect(fn () => $scanner->scan(FileSamples::temporary(FileSamples::png())))
            ->toThrow(ScannerUnavailable::class, 'size limit exceeded');
    });

    it('treats a silent daemon as unavailable after the timeout', function () {
        [$scanner, $server] = clamd(null, timeout: 1);

        expect(fn () => $scanner->scan(FileSamples::temporary(FileSamples::png())))
            ->toThrow(ScannerUnavailable::class, 'did not answer in time');
    });

    it('treats a refused connection as unavailable', function () {
        $scanner = new ClamAvScanner(sys_get_temp_dir().'/lms-no-clamd-'.uniqid().'.sock', '127.0.0.1', 3310, 1);

        expect(fn () => $scanner->scan(FileSamples::temporary(FileSamples::png())))
            ->toThrow(ScannerUnavailable::class, 'not reachable');
    });

    it('is bound when the scanner setting is clamav', function () {
        config(['lms.files.scanner' => 'clamav']);

        expect(app(FileScanner::class))->toBeInstanceOf(ClamAvScanner::class);
    });
});

describe('production guard', function () {
    it('refuses to boot production without ClamAV', function (mixed $driver) {
        expect(fn () => (new AssertFileScannerIsSafe)('production', $driver))
            ->toThrow(RuntimeException::class, 'FILE_SCANNER=clamav');
    })->with(['local', null, 'fake']);

    it('boots production with ClamAV and other environments with the stand-in', function (string $environment, string $driver) {
        (new AssertFileScannerIsSafe)($environment, $driver);

        expect(true)->toBeTrue();
    })->with([
        'production, clamav' => ['production', 'clamav'],
        'local, local' => ['local', 'local'],
        'testing, local' => ['testing', 'local'],
        'staging, local' => ['staging', 'local'],
    ]);
});
