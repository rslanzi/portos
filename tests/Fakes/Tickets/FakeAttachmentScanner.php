<?php

declare(strict_types=1);

namespace Tests\Fakes\Tickets;

use App\Domain\Tickets\Enums\ScanStatus;
use App\Domain\Tickets\Contracts\AttachmentScannerContract;
use App\Domain\Tickets\Exceptions\ScannerUnavailableException;

/** Treats any content holding the EICAR marker as infected. */
final class FakeAttachmentScanner implements AttachmentScannerContract
{
    public bool $available = true;

    public function scan(mixed $stream): ScanStatus
    {
        if (! $this->available) {
            throw ScannerUnavailableException::make();
        }

        return str_contains((string) stream_get_contents($stream), 'EICAR') ? ScanStatus::Infected : ScanStatus::Clean;
    }
}
