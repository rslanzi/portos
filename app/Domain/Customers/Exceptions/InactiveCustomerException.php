<?php

declare(strict_types=1);

namespace App\Domain\Customers\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class InactiveCustomerException extends DomainException
{
    public static function make(): self
    {
        return new self(__('This account is disabled.'));
    }

    public function errorCode(): string
    {
        return 'customers.account_disabled';
    }

    public function status(): int
    {
        return 403;
    }
}
