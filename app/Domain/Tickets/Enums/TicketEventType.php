<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Enums;

enum TicketEventType: string
{
    case Created = 'created';
    case Replied = 'replied';
    case NoteAdded = 'note_added';
    case StateChanged = 'state_changed';
    case PriorityChanged = 'priority_changed';
    case Assigned = 'assigned';
    case Reopened = 'reopened';
}
