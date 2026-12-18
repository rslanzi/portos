<?php

declare(strict_types=1);

use Livewire\Livewire;
use Tests\Support\Operators;
use Tests\Support\SaasClient;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use App\Domain\Tickets\Enums\TicketState;
use App\Domain\Tickets\Models\Attachment;
use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Tickets\Models\TicketMessage;
use App\Filament\Widgets\Tickets\TicketStats;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Tickets\Enums\MessageVisibility;
use App\Domain\Tickets\Queries\OperatorTickets;
use App\Domain\Tickets\Actions\TakeChargeAction;
use App\Filament\Resources\Tickets\TicketResource;
use App\Filament\Resources\Tickets\Pages\ViewTicket;
use App\Filament\Resources\Tickets\Pages\ListTickets;
use App\Domain\Tickets\Database\Factories\TicketFactory;
use App\Domain\Tickets\Http\Controllers\DownloadOperatorAttachmentController;

mutates(TakeChargeAction::class, OperatorTickets::class, DownloadOperatorAttachmentController::class);

beforeEach(function (): void {
    Storage::fake('local');
    $this->saas = SaasClient::create();
    $this->identity = $this->saas->identity('1');
    $this->ticket = TicketFactory::new()->forRequester($this->identity, $this->saas->category)->createOne(['subject' => 'Visibile']);
    $other = SaasClient::create();
    $this->foreign = TicketFactory::new()->forRequester($other->identity('1'), $other->category)->createOne(['subject' => 'Estraneo']);
    $this->agent = Operators::in($this->ticket->workspace_id);
    $this->actingAs($this->agent);
    $this->view = fn () => Livewire::test(ViewTicket::class, ['record' => $this->ticket->id]);
});

it('lists and counts only the tickets of accessible products', function (): void {
    Livewire::test(ListTickets::class)
        ->assertCanSeeTableRecords([$this->ticket])
        ->assertCanNotSeeTableRecords([$this->foreign])
        ->assertCountTableRecords(1);

    Livewire::test(TicketStats::class)->assertSeeInOrder(['Nuovi', '1', 'In corso']);
    $this->get(TicketResource::getUrl('view', ['record' => $this->foreign]))->assertNotFound();
});

it('shows nothing to an agent without products', function (): void {
    $this->actingAs(Operators::in($this->ticket->workspace_id, WorkspaceRole::Agent));

    Livewire::test(ListTickets::class)->assertCountTableRecords(0);
    $this->get(TicketResource::getUrl('view', ['record' => $this->ticket]))->assertNotFound();
});

it('searches and filters the inbox', function (): void {
    Livewire::test(ListTickets::class)
        ->searchTable('inesistente')->assertCountTableRecords(0)
        ->searchTable($this->ticket->reference)->assertCountTableRecords(1)
        ->searchTable()
        ->filterTable('state', TicketState::Closed->value)->assertCountTableRecords(0)
        ->removeTableFilter('state')
        ->filterTable('priority', TicketPriority::Normal->value)->assertCountTableRecords(1);
});

it('takes charge of a ticket and replies with an attachment', function (): void {
    ($this->view)()->callAction('takeCharge');

    expect($this->ticket->refresh()->assignee_id)->toBe($this->agent->id)
        ->and($this->ticket->state)->toBe(TicketState::InProgress);

    ($this->view)()->callAction('reply', ['body' => 'Stiamo verificando', 'files' => [UploadedFile::fake()->createWithContent('log.txt', 'ok')]])
        ->assertHasNoActionErrors();

    $message = TicketMessage::query()->sole();
    expect($message->visibility)->toBe(MessageVisibility::Public)
        ->and(Attachment::query()->sole()->message_id)->toBe($message->id);
    ($this->view)()->assertSee('Stiamo verificando')->assertSee('log.txt');
});

it('keeps an internal note and its file away from the customer', function (): void {
    ($this->view)()->callAction('note', ['body' => 'Solo per noi', 'files' => [UploadedFile::fake()->createWithContent('interno.txt', 'x')]]);
    $attachment = Attachment::query()->sole();

    ($this->view)()->assertSee('Nota interna')->assertSee('Solo per noi');
    $this->get(route('tickets.attachments.download', ['attachment' => $attachment->id]))->assertOk()->assertDownload('interno.txt');
    $this->getJson("/api/v1/tickets/{$this->ticket->id}/messages", $this->saas->headers())->assertJsonPath('meta.total', 0);
});

it('serves operator downloads only to who can see the ticket', function (): void {
    ($this->view)()->callAction('note', ['body' => 'n', 'files' => [UploadedFile::fake()->createWithContent('a.txt', 'x')]]);
    $url = route('tickets.attachments.download', ['attachment' => Attachment::query()->sole()->id]);

    $this->actingAs(Operators::in($this->foreign->workspace_id))->get($url)->assertNotFound();
    auth()->logout();
    $this->get($url)->assertRedirect('/admin/login');
});

it('changes priority, assignment and state', function (): void {
    $colleague = Operators::in($this->ticket->workspace_id);

    ($this->view)()
        ->callAction('priority', ['priority' => TicketPriority::Urgent->value])
        ->callAction('assign', ['assignee_id' => $colleague->id])
        ->callAction('state', ['state' => TicketState::InProgress->value]);

    expect($this->ticket->refresh()->priority)->toBe(TicketPriority::Urgent)
        ->and($this->ticket->assignee_id)->toBe($colleague->id)
        ->and($this->ticket->state)->toBe(TicketState::InProgress);
});

it('refuses an assignee from outside the product and an impossible state', function (): void {
    ($this->view)()
        ->callAction('assign', ['assignee_id' => Operators::in($this->foreign->workspace_id)->id])
        ->assertHasActionErrors(['assignee_id']);
    ($this->view)()->callAction('state', ['state' => TicketState::Closed->value])->assertHasActionErrors(['state']);

    expect($this->ticket->refresh()->assignee_id)->toBeNull()->and($this->ticket->state)->toBe(TicketState::New);
});

it('offers no change on a closed ticket', function (): void {
    $this->ticket->forceFill(['state' => TicketState::Closed])->save();

    ($this->view)()->assertActionHidden('reply')->assertActionHidden('note')->assertActionHidden('assign')
        ->assertActionHidden('priority')->assertActionHidden('state')->assertActionHidden('takeCharge');
});

it('flags unread customer messages until the ticket is opened', function (): void {
    $this->postJson("/api/v1/tickets/{$this->ticket->id}/messages", ['message' => 'Novità'], $this->saas->headers())->assertCreated();
    $this->actingAs($this->agent, 'web');

    Livewire::test(ListTickets::class)->assertTableColumnStateSet('unread', true, $this->ticket);
    ($this->view)();
    Livewire::test(ListTickets::class)->assertTableColumnStateSet('unread', false, $this->ticket);
});
