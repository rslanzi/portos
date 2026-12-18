<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class NotRequesterException extends DomainException
{
    public static function make(): self
    {
        return new self(__('Only the requester can change this ticket.'));
    }

    public function errorCode(): string
    {
        return 'tickets.not_requester';
    }

    public function status(): int
    {
        return 403;
    }
}
