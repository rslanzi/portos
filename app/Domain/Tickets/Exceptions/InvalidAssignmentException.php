<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class InvalidAssignmentException extends DomainException
{
    public static function make(): self
    {
        return new self(__('The assignee or department cannot work on this product.'));
    }

    public function errorCode(): string
    {
        return 'tickets.invalid_assignment';
    }
}
