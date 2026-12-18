<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Contracts;

use App\Domain\Tickets\Enums\ScanStatus;
use App\Domain\Tickets\Exceptions\ScannerUnavailableException;

/** Anti-malware check of one attachment. */
interface AttachmentScannerContract
{
    /**
     * @pre  $stream is a readable stream positioned at the start of the file.
     *
     * @post Returns Clean or Infected, never Pending. The file is not changed.
     *
     * @param  resource  $stream
     *
     * @throws ScannerUnavailableException when no verdict can be given: the file must stay unavailable
     */
    public function scan(mixed $stream): ScanStatus;
}
