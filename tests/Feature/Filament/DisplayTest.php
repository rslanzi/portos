<?php

declare(strict_types=1);

use Livewire\Livewire;
use Tests\Support\Operators;
use Tests\Support\SaasClient;
use Filament\Tables\Columns\IconColumn;
use App\Domain\Tickets\Enums\ScanStatus;
use App\Domain\Tickets\Models\Attachment;
use App\Domain\Tickets\Models\TicketMessage;
use App\Filament\Resources\Tickets\Pages\ViewTicket;
use App\Filament\Resources\Tickets\Pages\ListTickets;
use App\Domain\Tickets\Database\Factories\TicketFactory;
use App\Filament\Resources\Customers\Pages\ListCustomerAccounts;

beforeEach(function (): void {
    $this->saas = SaasClient::create();
    $this->identity = $this->saas->identity('1');
    $this->travelTo('2026-12-18 21:30:00');
    $this->ticket = TicketFactory::new()->forRequester($this->identity, $this->saas->category)->createOne();
    $this->actingAs(Operators::in($this->ticket->workspace_id));
});

it('shows operators local time, while storing UTC', function (): void {
    $message = TicketMessage::query()->forceCreate(['ticket_id' => $this->ticket->id, 'author_kind' => 'customer', 'author_identity_id' => $this->identity->id, 'body' => 'x']);

    Livewire::test(ViewTicket::class, ['record' => $this->ticket->id])->assertSee('18/12/2026 22:30')->assertDontSee('18/12/2026 21:30');
    expect($message->refresh()->created_at->format('H:i e'))->toBe('21:30 UTC');
});

it('does not paint read tickets as an alarm', function (): void {
    Livewire::test(ListTickets::class)->assertTableColumnExists('unread', fn (IconColumn $column): bool => $column->getColor(true) === 'warning' && $column->getColor(false) === 'gray', $this->ticket);
});

it('says that an infected file was removed', function (): void {
    $message = TicketMessage::query()->forceCreate(['ticket_id' => $this->ticket->id, 'author_kind' => 'customer', 'author_identity_id' => $this->identity->id, 'body' => 'x']);
    Attachment::query()->forceCreate(['message_id' => $message->id, 'storage_key' => 'a/b', 'filename' => 'virus.txt', 'mime' => 'text/plain', 'size' => 1, 'scan_status' => ScanStatus::Infected]);

    Livewire::test(ViewTicket::class, ['record' => $this->ticket->id])->assertSee('rimosso: file non sicuro');
    $this->getJson("/api/v1/tickets/{$this->ticket->id}/messages", $this->saas->headers('1'))
        ->assertOk()->assertJsonPath('data.0.attachments.0.removed', true)->assertJsonPath('data.0.attachments.0.downloadable', false);
});

it('names the account of a product without tenants in words', function (): void {
    Livewire::test(ListTickets::class)->assertTableColumnFormattedStateSet('account.name', 'Senza tenant', $this->ticket);
    Livewire::test(ViewTicket::class, ['record' => $this->ticket->id])->assertSee('Senza tenant');
    Livewire::test(ListCustomerAccounts::class)->assertTableColumnFormattedStateSet('name', 'Senza tenant', $this->ticket->account);
});

it('offers to take charge only while it would change something', function (): void {
    $view = fn () => Livewire::test(ViewTicket::class, ['record' => $this->ticket->id]);

    $view()->assertActionVisible('takeCharge')->callAction('takeCharge');
    $view()->assertActionHidden('takeCharge');

    $this->actingAs(Operators::in($this->ticket->workspace_id));
    $view()->assertActionVisible('takeCharge');
});
