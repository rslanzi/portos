<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class UnknownCategoryException extends DomainException
{
    public static function make(): self
    {
        return new self(__('Unknown category.'));
    }

    public function errorCode(): string
    {
        return 'tickets.unknown_category';
    }
}
