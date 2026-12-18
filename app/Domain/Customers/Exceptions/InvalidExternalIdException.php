<?php

declare(strict_types=1);

namespace App\Domain\Customers\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class InvalidExternalIdException extends DomainException
{
    public static function make(): self
    {
        return new self(__('External identifiers cannot be blank.'));
    }

    public function errorCode(): string
    {
        return 'customers.invalid_external_id';
    }
}
