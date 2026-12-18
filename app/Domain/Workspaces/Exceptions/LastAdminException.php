<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class LastAdminException extends DomainException
{
    public static function make(): self
    {
        return new self(__('A workspace needs at least one administrator.'));
    }

    public function errorCode(): string
    {
        return 'workspaces.last_admin';
    }
}
