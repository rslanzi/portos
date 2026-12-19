<?php

declare(strict_types=1);

use Tests\Support\Operators;
use Tests\Support\SaasClient;
use Illuminate\Support\Facades\Mail;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Tickets\Enums\MessageVisibility;
use App\Domain\Customers\Models\ExternalIdentity;
use App\Domain\Notifications\Enums\DeliveryStatus;
use App\Domain\Notifications\Mail\AgentTicketMail;
use App\Domain\Tickets\Actions\AssignTicketAction;
use App\Domain\Notifications\Mail\CustomerReplyMail;
use App\Domain\Tickets\Actions\PostAgentMessageAction;
use App\Domain\Notifications\Actions\SendDeliveryAction;
use App\Domain\Notifications\Models\NotificationDelivery;
use App\Domain\Notifications\Actions\QueueNotificationAction;

mutates(SendDeliveryAction::class, QueueNotificationAction::class);

beforeEach(function (): void {
    Mail::fake();
    $this->saas = SaasClient::create();
    $this->admin = Operators::in($this->saas->installation->application->workspace_id);
    $this->outsider = Operators::in($this->saas->installation->application->workspace_id, WorkspaceRole::Agent);
    $this->open = function (): Ticket {
        $this->saas->identity('1')->forceFill(['email' => 'customer@example.test'])->save();
        $id = $this->postJson('/api/v1/tickets', $this->saas->ticketPayload(), $this->saas->headers('1'))->assertCreated()->json('data.id');

        return Ticket::query()->findOrFail($id);
    };
});

it('tells the operators of the product about a new ticket, once', function (): void {
    $ticket = ($this->open)();

    Mail::assertSent(AgentTicketMail::class, 1);
    Mail::assertSent(AgentTicketMail::class, fn (AgentTicketMail $mail): bool => $mail->hasTo($this->admin->email));
    app(QueueNotificationAction::class)->forAgent("ticket_opened:{$ticket->id}", $ticket->id, $this->admin->id);
    Mail::assertSent(AgentTicketMail::class, 1);
    expect(NotificationDelivery::query()->sole()->status)->toBe(DeliveryStatus::Sent);
});

it('tells the assignee about an assignment by someone else and about replies', function (): void {
    $ticket = ($this->open)();
    $colleague = Operators::in($ticket->workspace_id);

    app(AssignTicketAction::class)->execute($ticket->id, $this->admin->id, $colleague->id, null);
    Mail::assertSent(AgentTicketMail::class, fn (AgentTicketMail $mail): bool => $mail->hasTo($colleague->email));
    $sent = NotificationDelivery::query()->count();

    app(AssignTicketAction::class)->execute($ticket->id, $colleague->id, $colleague->id, null);
    expect(NotificationDelivery::query()->count())->toBe($sent);

    $this->postJson("/api/v1/tickets/{$ticket->id}/messages", ['message' => 'Ancora'], $this->saas->headers('1'))->assertCreated();
    expect(NotificationDelivery::query()->count())->toBe($sent + 1)
        ->and(NotificationDelivery::query()->latest('id')->firstOrFail()->recipient_id)->toBe((string) $colleague->id);
});

it('tells the requester about a public reply without any of its content', function (): void {
    $ticket = ($this->open)();

    app(PostAgentMessageAction::class)->execute($ticket->id, $this->admin->id, 'Testo riservato al gestionale', MessageVisibility::Public);

    Mail::assertSent(CustomerReplyMail::class, function (CustomerReplyMail $mail) use ($ticket): bool {
        $html = $mail->render();

        return $mail->hasTo('customer@example.test') && str_contains($html, $ticket->reference)
            && ! str_contains($html, 'Testo riservato') && ! str_contains($html, $ticket->subject);
    });
});

it('never tells the customer about an internal note', function (): void {
    $ticket = ($this->open)();

    app(PostAgentMessageAction::class)->execute($ticket->id, $this->admin->id, 'Nota', MessageVisibility::Internal);

    Mail::assertNotSent(CustomerReplyMail::class);
});

it('skips a recipient who lost access or has no address', function (): void {
    $ticket = ($this->open)();
    ExternalIdentity::query()->whereKey($ticket->requester_id)->update(['active' => false]);
    $queue = app(QueueNotificationAction::class);

    $queue->forRequester('k1', $ticket->id);
    $queue->forAgent('k2', $ticket->id, $this->outsider->id);

    Mail::assertNotSent(CustomerReplyMail::class);
    Mail::assertNotSent(AgentTicketMail::class, fn (AgentTicketMail $mail): bool => $mail->hasTo($this->outsider->email));
    expect(NotificationDelivery::query()->where('status', DeliveryStatus::Skipped)->count())->toBe(2);
});
