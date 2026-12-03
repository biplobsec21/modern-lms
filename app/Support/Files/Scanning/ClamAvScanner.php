<?php

declare(strict_types=1);

namespace App\Support\Files\Scanning;

use Closure;

/**
 * Scans with a ClamAV daemon (clamd) over a unix socket or TCP, using its
 * documented INSTREAM command: the bytes are streamed in length-prefixed
 * chunks and clamd answers "stream: OK", "stream: <name> FOUND" or an error.
 */
final class ClamAvScanner implements FileScanner
{
    private const int CHUNK = 64 * 1024;

    /** @var Closure(): resource */
    private readonly Closure $connect;

    /**
     * @param  (Closure(): resource)|null  $connect  opens the connection; tests pass their own
     */
    public function __construct(
        private readonly ?string $socket,
        private readonly string $host,
        private readonly int $port,
        private readonly int $timeout,
        ?Closure $connect = null,
    ) {
        $this->connect = $connect ?? fn () => $this->open();
    }

    public function scan(string $path): ScanResult
    {
        $file = @fopen($path, 'rb');

        if ($file === false) {
            throw new ScannerUnavailable('The file to scan could not be opened.');
        }

        $connection = ($this->connect)();

        try {
            stream_set_timeout($connection, $this->timeout);

            $this->write($connection, "zINSTREAM\0");

            while (! feof($file)) {
                $chunk = fread($file, self::CHUNK);

                if ($chunk === false) {
                    throw new ScannerUnavailable('The file to scan could not be read.');
                }

                if ($chunk !== '') {
                    $this->write($connection, pack('N', strlen($chunk)).$chunk);
                }
            }

            $this->write($connection, pack('N', 0));

            return $this->interpret($this->readReply($connection));
        } finally {
            fclose($file);
            fclose($connection);
        }
    }

    private function interpret(string $reply): ScanResult
    {
        $reply = trim($reply, "\0\r\n ");

        if (preg_match('/^(?:stream|[^:]*):\s*OK$/', $reply) === 1) {
            return ScanResult::clean();
        }

        if (preg_match('/^(?:stream|[^:]*):\s*(.+)\s+FOUND$/', $reply, $matches) === 1) {
            return ScanResult::infected($matches[1]);
        }

        throw new ScannerUnavailable('ClamAV did not scan the file: '.mb_substr($reply === '' ? 'no reply' : $reply, 0, 200));
    }

    /**
     * @return resource
     */
    private function open()
    {
        $address = $this->socket !== null && $this->socket !== ''
            ? 'unix://'.$this->socket
            : sprintf('tcp://%s:%d', $this->host, $this->port);

        $connection = @stream_socket_client($address, $code, $message, $this->timeout);

        if ($connection === false) {
            throw new ScannerUnavailable("ClamAV is not reachable at {$address}: {$message}");
        }

        return $connection;
    }

    /**
     * @param  resource  $connection
     */
    private function write($connection, string $bytes): void
    {
        while ($bytes !== '') {
            $written = @fwrite($connection, $bytes);

            if ($written === false || $written === 0) {
                $this->failIfTimedOut($connection);

                throw new ScannerUnavailable('The connection to ClamAV was closed while sending the file.');
            }

            $bytes = substr($bytes, $written);
        }
    }

    /**
     * @param  resource  $connection
     */
    private function readReply($connection): string
    {
        $reply = '';

        while (! feof($connection)) {
            $byte = fread($connection, 1);

            if ($byte === false || $byte === '') {
                $this->failIfTimedOut($connection);

                break;
            }

            if ($byte === "\0") {
                break;
            }

            $reply .= $byte;

            if (strlen($reply) > 1024) {
                break;
            }
        }

        return $reply;
    }

    /**
     * @param  resource  $connection
     */
    private function failIfTimedOut($connection): void
    {
        if (stream_get_meta_data($connection)['timed_out']) {
            throw new ScannerUnavailable('ClamAV did not answer in time.');
        }
    }
}
