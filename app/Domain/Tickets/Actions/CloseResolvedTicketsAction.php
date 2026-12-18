<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Actions;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Tickets\Enums\TicketState;
use Illuminate\Database\Eloquent\Collection;

final readonly class CloseResolvedTicketsAction
{
    private const int IDLE_DAYS = 7;

    public function __construct(private ChangeTicketStateAction $changeState) {}

    public function execute(): int
    {
        $limit = now()->subDays(self::IDLE_DAYS);
        $closed = 0;

        Ticket::query()
            ->where('state', TicketState::Resolved)
            ->where('last_activity_at', '<=', $limit)
            ->select('id')
            ->chunkById(100, function (Collection $tickets) use ($limit, &$closed): void {
                foreach ($tickets as $ticket) {
                    $closed += $this->closeIfStillIdle($ticket->id, $limit) ? 1 : 0;
                }
            });

        return $closed;
    }

    /** Re-checked under lock: the customer may have reopened it meanwhile. */
    private function closeIfStillIdle(string $ticketId, CarbonInterface $limit): bool
    {
        return DB::transaction(function () use ($ticketId, $limit): bool {
            $isIdle = Ticket::query()
                ->whereKey($ticketId)
                ->where('state', TicketState::Resolved)
                ->where('last_activity_at', '<=', $limit)
                ->lockForUpdate()
                ->exists();

            if ($isIdle) {
                $this->changeState->execute($ticketId, TicketState::Closed, null);
            }

            return $isIdle;
        });
    }
}
