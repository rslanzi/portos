<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class SharingNotAllowedException extends DomainException
{
    public static function make(): self
    {
        return new self(__('This product does not allow shared tickets.'));
    }

    public function errorCode(): string
    {
        return 'tickets.sharing_not_allowed';
    }
}
