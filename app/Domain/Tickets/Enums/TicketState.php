<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Enums;

enum TicketState: string
{
    case New = 'new';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case WaitingCustomer = 'waiting_customer';
    case WaitingInternal = 'waiting_internal';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function acceptsCustomerReply(): bool
    {
        return $this !== self::Resolved && $this !== self::Closed;
    }
}
