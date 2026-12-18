<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class IdempotencyConflictException extends DomainException
{
    public static function make(): self
    {
        return new self(__('This idempotency key was already used with different data.'));
    }

    public function errorCode(): string
    {
        return 'tickets.idempotency_conflict';
    }

    public function status(): int
    {
        return 409;
    }
}
