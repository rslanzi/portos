<?php

declare(strict_types=1);

namespace App\Domain\Applications\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class MissingCredentialScopeException extends DomainException
{
    public static function make(): self
    {
        return new self(__('A credential needs at least one scope.'));
    }
}
