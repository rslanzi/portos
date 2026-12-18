<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class TicketNotWritableException extends DomainException
{
    public static function make(): self
    {
        return new self(__('The ticket no longer accepts this change.'));
    }

    public function errorCode(): string
    {
        return 'tickets.not_writable';
    }

    public function status(): int
    {
        return 409;
    }
}
