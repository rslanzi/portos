<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Exceptions;

use RuntimeException;

final class ScannerUnavailableException extends RuntimeException
{
    public static function make(): self
    {
        return new self('The attachment scanner cannot answer.');
    }
}
