<?php

declare(strict_types=1);

use App\Domain\Tickets\Enums\ScanStatus;
use App\Domain\Tickets\Services\ClamAvScanner;
use Tests\Fakes\Tickets\FakeAttachmentScanner;
use App\Domain\Tickets\Services\UnavailableScanner;
use App\Domain\Tickets\Contracts\AttachmentScannerContract;
use App\Domain\Tickets\Exceptions\ScannerUnavailableException;

mutates(ClamAvScanner::class, UnavailableScanner::class);

/** A socket whose other end already holds the answer clamd would give. */
function clamdAnswering(string $answer, mixed &$server = null): ClamAvScanner
{
    return new ClamAvScanner(function () use ($answer, &$server) {
        [$client, $server] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        fwrite($server, $answer);
        // End of the answers: a silent scanner is seen at once, without waiting for the timeout.
        stream_socket_shutdown($server, STREAM_SHUT_WR);

        return $client;
    });
}

function contentStream(string $content): mixed
{
    $stream = fopen('php://memory', 'r+');
    fwrite($stream, $content);
    rewind($stream);

    return $stream;
}

dataset('scanners', [
    'clamav' => [fn (bool $infected): AttachmentScannerContract => clamdAnswering($infected ? "stream: Eicar-Signature FOUND\0" : "stream: OK\0")],
    'fake' => [fn (): AttachmentScannerContract => new FakeAttachmentScanner],
]);

it('answers clean or infected, never pending', function (Closure $scanner): void {
    expect($scanner(false)->scan(contentStream('harmless')))->toBe(ScanStatus::Clean)
        ->and($scanner(true)->scan(contentStream('EICAR')))->toBe(ScanStatus::Infected);
})->with('scanners');

it('throws when it cannot answer', function (AttachmentScannerContract $scanner): void {
    $scanner->scan(contentStream('x'));
})->with([
    'unreachable clamav' => fn (): ClamAvScanner => new ClamAvScanner(fn (): false => false),
    'clamav error' => fn (): ClamAvScanner => clamdAnswering("INSTREAM size limit exceeded. ERROR\0"),
    'silent clamav' => fn (): ClamAvScanner => clamdAnswering(''),
    'no scanner configured' => fn (): UnavailableScanner => new UnavailableScanner,
    'fake' => fn () => tap(new FakeAttachmentScanner, fn ($fake): false => $fake->available = false),
])->throws(ScannerUnavailableException::class);

it('sends the whole file with the INSTREAM protocol', function (): void {
    $server = null;
    $content = str_repeat('a', 9000);

    clamdAnswering("stream: OK\0", $server)->scan(contentStream($content));

    $sent = stream_get_contents($server);
    expect($sent)->toStartWith("zINSTREAM\0" . pack('N', 8192))
        ->toEndWith(pack('N', 808) . str_repeat('a', 808) . pack('N', 0));
});
