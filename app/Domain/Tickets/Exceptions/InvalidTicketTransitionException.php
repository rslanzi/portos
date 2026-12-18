<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class InvalidTicketTransitionException extends DomainException
{
    public static function make(): self
    {
        return new self(__('The ticket cannot move to this state.'));
    }

    public function errorCode(): string
    {
        return 'tickets.invalid_transition';
    }

    public function status(): int
    {
        return 409;
    }
}
