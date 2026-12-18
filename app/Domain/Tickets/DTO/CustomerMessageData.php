<?php

declare(strict_types=1);

namespace App\Domain\Tickets\DTO;

use App\Domain\Customers\DTO\Requester;

final readonly class CustomerMessageData
{
    /** @param list<string> $uploadIds */
    public function __construct(
        public Requester $requester,
        public string $ticketId,
        public string $message,
        public array $uploadIds = [],
    ) {}
}
