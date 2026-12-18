<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Services;

use App\Domain\Tickets\Enums\ScanStatus;
use App\Domain\Tickets\Contracts\AttachmentScannerContract;
use App\Domain\Tickets\Exceptions\ScannerUnavailableException;

/** Used when no scanner is configured: nothing is ever declared clean. */
final class UnavailableScanner implements AttachmentScannerContract
{
    public function scan(mixed $stream): ScanStatus
    {
        throw ScannerUnavailableException::make();
    }
}
