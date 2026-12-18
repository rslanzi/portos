<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class PasswordRequiredException extends DomainException
{
    public static function make(): self
    {
        return new self(__('A new operator needs a password.'));
    }

    public function errorCode(): string
    {
        return 'workspaces.password_required';
    }
}
