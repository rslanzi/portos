<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

/** A business rule violation, rendered by the API with its status and stable code. */
abstract class DomainException extends \DomainException
{
    abstract public function errorCode(): string;

    public function status(): int
    {
        return 422;
    }
}
