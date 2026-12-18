<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Actions;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Notifications\Enums\RecipientType;
use App\Domain\Notifications\Enums\DeliveryStatus;
use App\Domain\Notifications\Mail\AgentTicketMail;
use App\Domain\Notifications\Mail\CustomerReplyMail;
use App\Domain\Notifications\Models\NotificationDelivery;
use App\Domain\Applications\Queries\AccessibleApplications;

final readonly class SendDeliveryAction
{
    public function __construct(private AccessibleApplications $applications) {}

    /** Access and address are checked when sending, not when the event happened. */
    public function execute(string $deliveryId): void
    {
        $delivery = NotificationDelivery::query()->with('ticket')->findOrFail($deliveryId);

        if ($delivery->status !== DeliveryStatus::Pending) {
            return;
        }

        [$address, $mail] = $delivery->recipient_type === RecipientType::Agent
            ? $this->forAgent($delivery->ticket, (int) $delivery->recipient_id)
            : $this->forRequester($delivery->ticket);

        if ($address !== null) {
            Mail::to($address)->send($mail);
        }

        $delivery->status = $address === null ? DeliveryStatus::Skipped : DeliveryStatus::Sent;
        $delivery->sent_at = $address === null ? null : now();
        $delivery->save();
    }

    /** @return array{string|null, Mailable} */
    private function forAgent(Ticket $ticket, int $agentId): array
    {
        $agent = User::query()->find($agentId);
        $allowed = $agent !== null && $this->applications->for($agent)->whereKey($ticket->application_id)->exists();

        return [$allowed ? $agent->email : null, new AgentTicketMail($ticket->reference, url("/admin/tickets/{$ticket->id}"))];
    }

    /** @return array{string|null, Mailable} */
    private function forRequester(Ticket $ticket): array
    {
        $requester = $ticket->requester;
        $allowed = $requester->active && $requester->account->active;

        return [$allowed ? $requester->email : null, new CustomerReplyMail($ticket->reference, $ticket->application->name)];
    }
}
