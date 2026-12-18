<?php

declare(strict_types=1);

namespace App\Domain\Tickets\DTO;

use App\Domain\Customers\DTO\Requester;
use App\Domain\Tickets\Enums\TicketImpact;
use App\Domain\Shared\DTO\InstallationScope;
use App\Domain\Tickets\Enums\TicketVisibility;

final readonly class CreateTicketData
{
    /**
     * @param  array<string, string>  $context
     * @param  list<string>  $uploadIds
     */
    public function __construct(
        public InstallationScope $scope,
        public Requester $requester,
        public string $categoryKey,
        public string $subject,
        public string $message,
        public ?TicketImpact $impact = null,
        public TicketVisibility $visibility = TicketVisibility::Private,
        public array $context = [],
        public array $uploadIds = [],
    ) {}
}
