<?php

declare(strict_types=1);

namespace App\Domain\Customers\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class IdentityNotSyncedException extends DomainException
{
    public static function make(): self
    {
        return new self(__('Sync the user before calling this endpoint.'));
    }

    public function errorCode(): string
    {
        return 'customers.identity_not_synced';
    }

    public function status(): int
    {
        return 409;
    }
}
