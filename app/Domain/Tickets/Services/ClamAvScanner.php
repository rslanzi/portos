<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Services;

use Closure;
use App\Domain\Tickets\Enums\ScanStatus;
use App\Domain\Tickets\Contracts\AttachmentScannerContract;
use App\Domain\Tickets\Exceptions\ScannerUnavailableException;

/** clamd over its INSTREAM command: length prefixed chunks, then an empty one. */
final readonly class ClamAvScanner implements AttachmentScannerContract
{
    private const int CHUNK_BYTES = 8192;

    /** @param Closure(): (resource|false) $connect */
    public function __construct(private Closure $connect) {}

    public static function at(string $host, int $port, int $timeoutSeconds): self
    {
        return new self(function () use ($host, $port, $timeoutSeconds) {
            $socket = @stream_socket_client("tcp://{$host}:{$port}", $errorCode, $errorMessage, $timeoutSeconds);

            if ($socket !== false) {
                stream_set_timeout($socket, $timeoutSeconds);
            }

            return $socket;
        });
    }

    public function scan(mixed $stream): ScanStatus
    {
        $socket = ($this->connect)();

        if ($socket === false) {
            throw ScannerUnavailableException::make();
        }

        try {
            $this->send($socket, "zINSTREAM\0");

            while (($chunk = (string) fread($stream, self::CHUNK_BYTES)) !== '') {
                $this->send($socket, pack('N', strlen($chunk)) . $chunk);
            }

            $this->send($socket, pack('N', 0));
            $answer = trim((string) stream_get_line($socket, 1024, "\0"));
        } finally {
            fclose($socket);
        }

        return match (true) {
            str_ends_with($answer, ' OK') => ScanStatus::Clean,
            str_ends_with($answer, ' FOUND') => ScanStatus::Infected,
            default => throw ScannerUnavailableException::make(),
        };
    }

    /** @param resource $socket */
    private function send(mixed $socket, string $data): void
    {
        for ($sent = 0; $sent < strlen($data); $sent += $written) {
            $written = @fwrite($socket, substr($data, $sent));

            if ($written === false || $written === 0) {
                throw ScannerUnavailableException::make();
            }
        }
    }
}
