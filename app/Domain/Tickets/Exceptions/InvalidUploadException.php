<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class InvalidUploadException extends DomainException
{
    public static function make(): self
    {
        return new self(__('An attachment is missing, expired or already used.'));
    }

    public function errorCode(): string
    {
        return 'tickets.invalid_upload';
    }
}
