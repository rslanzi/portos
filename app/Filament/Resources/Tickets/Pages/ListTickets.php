<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tickets\Pages;

use Override;
use Filament\Resources\Pages\ListRecords;
use App\Filament\Resources\Tickets\TicketResource;

final class ListTickets extends ListRecords
{
    #[Override]
    protected static string $resource = TicketResource::class;
}
