<?php

namespace App\Services;

use RuntimeException;

/**
 * Sends data to a local ClamAV daemon (clamd) using the INSTREAM protocol.
 *
 * scan() and scanString() return ['status' => 'clean'|'infected', 'message' => ..., 'signature' => ...].
 * They throw RuntimeException when ClamAV cannot be reached or answers badly.
 * Callers must treat an exception as "antivirus scan unavailable",
 * never as a clean result.
 */
class ClamAvScanner
{
    private const CHUNK_SIZE = 65536;

    /** True when clamd answers a PING. Used for the online/offline indicator. */
    public function isAvailable(): bool
    {
        try {
            $socket = $this->connect();
        } catch (RuntimeException) {
            return false;
        }

        try {
            fwrite($socket, "zPING\0");

            return str_starts_with(trim((string) stream_get_contents($socket)), 'PONG');
        } finally {
            fclose($socket);
        }
    }

    /** Scans a file on disk. */
    public function scan(string $path): array
    {
        $handle = @fopen($path, 'rb');
        if (! $handle) {
            throw new RuntimeException('Cannot read the uploaded file.');
        }

        try {
            return $this->scanStream($handle);
        } finally {
            fclose($handle);
        }
    }

    /** Scans text that only exists in memory. Nothing is written to disk. */
    public function scanString(string $content): array
    {
        $handle = fopen('php://memory', 'r+b');
        fwrite($handle, $content);
        rewind($handle);

        try {
            return $this->scanStream($handle);
        } finally {
            fclose($handle);
        }
    }

    /** @param resource $handle */
    private function scanStream($handle): array
    {
        $socket = $this->connect();

        try {
            fwrite($socket, "zINSTREAM\0");

            while (! feof($handle)) {
                $chunk = fread($handle, self::CHUNK_SIZE);
                if ($chunk === false) {
                    throw new RuntimeException('Reading the data failed.');
                }
                if ($chunk === '') {
                    continue;
                }
                // Each chunk is prefixed with its length (4 bytes, network order).
                fwrite($socket, pack('N', strlen($chunk)) . $chunk);
            }

            // A zero-length chunk marks the end of the stream.
            fwrite($socket, pack('N', 0));

            $response = '';
            while (! feof($socket)) {
                $part = fread($socket, 4096);
                if ($part === false || $part === '') {
                    break;
                }
                $response .= $part;
            }

            if (stream_get_meta_data($socket)['timed_out'] ?? false) {
                throw new RuntimeException('ClamAV timed out.');
            }

            $response = trim($response); // also strips the trailing NUL byte

            if (str_ends_with($response, 'OK')) {
                return [
                    'status'    => 'clean',
                    'message'   => 'ClamAV found no known malware signature. This does not guarantee the file is safe.',
                    'signature' => null,
                ];
            }

            if (str_ends_with($response, 'FOUND')) {
                return [
                    'status'    => 'infected',
                    'message'   => 'ClamAV detected a known malware signature.',
                    'signature' => preg_replace('/^.*?:\s*(.*?)\s+FOUND$/s', '$1', $response),
                ];
            }

            throw new RuntimeException('Unexpected ClamAV response: ' . $response);
        } finally {
            fclose($socket);
        }
    }

    /** @return resource */
    private function connect()
    {
        $host    = (string) config('cybershield.clamav.host', '127.0.0.1');
        $port    = (int) config('cybershield.clamav.port', 3310);
        $timeout = (float) config('cybershield.clamav.timeout', 10);

        $socket = @fsockopen($host, $port, $errno, $errstr, $timeout);
        if (! $socket) {
            throw new RuntimeException("Cannot connect to ClamAV at {$host}:{$port}. Is it running?");
        }
        stream_set_timeout($socket, (int) ceil($timeout));

        return $socket;
    }
}
