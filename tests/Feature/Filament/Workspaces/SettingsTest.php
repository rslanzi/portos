<?php

declare(strict_types=1);

use Livewire\Livewire;
use Tests\Support\Operators;
use Tests\Support\SaasClient;
use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditEntry;
use App\Domain\Workspaces\Models\Workspace;
use App\Filament\Pages\Workspaces\Settings;
use App\Domain\Tickets\Models\TicketMessage;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Filament\Resources\Tickets\Pages\ViewTicket;
use App\Domain\Tickets\Database\Factories\TicketFactory;
use App\Domain\Workspaces\Queries\WorkspaceDisplaySettings;
use App\Domain\Workspaces\Actions\SaveWorkspaceSettingsAction;
use App\Domain\Workspaces\Database\Factories\WorkspaceFactory;

mutates(SaveWorkspaceSettingsAction::class, WorkspaceDisplaySettings::class);

beforeEach(function (): void {
    $this->saas = SaasClient::create();
    $this->identity = $this->saas->identity('1');
    $this->travelTo('2026-12-18 21:30:00');
    $this->ticket = TicketFactory::new()->forRequester($this->identity, $this->saas->category)->createOne();
    TicketMessage::query()->forceCreate(['ticket_id' => $this->ticket->id, 'author_kind' => 'customer', 'author_identity_id' => $this->identity->id, 'body' => 'x']);
    $this->workspaceId = $this->ticket->workspace_id;
    $this->admin = Operators::in($this->workspaceId);
    $this->actingAs($this->admin);
    $this->view = fn () => Livewire::test(ViewTicket::class, ['record' => $this->ticket->id]);
});

it('shows dates with the installation defaults until a workspace chooses its own', function (): void {
    ($this->view)()->assertSee('18/12/2026 22:30');
});

it('lets an administrator choose time zone and date format', function (): void {
    ($this->view)()->assertSee('18/12/2026 22:30');

    Livewire::test(Settings::class)
        ->assertSchemaStateSet(['timezone' => 'Europe/Rome', 'date_format' => 'd/m/Y'])
        ->fillForm(['timezone' => 'America/New_York', 'date_format' => 'm/d/Y'])
        ->call('save')->assertHasNoFormErrors();

    ($this->view)()->assertSee('12/18/2026 16:30')->assertDontSee('18/12/2026');
    Livewire::test(Settings::class)->assertSchemaStateSet(['timezone' => 'America/New_York', 'date_format' => 'm/d/Y']);
    expect(AuditEntry::query()->where('action', AuditAction::WorkspaceSettingsSaved)->sole()->subject_id)->toBe($this->workspaceId);
});

it('keeps the other settings of the workspace', function (): void {
    Workspace::query()->findOrFail($this->workspaceId)->forceFill(['settings' => ['other' => 'kept']])->save();

    Livewire::test(Settings::class)->fillForm(['date_format' => 'Y-m-d'])->call('save');

    expect(Workspace::query()->findOrFail($this->workspaceId)->settings)->toMatchArray(['other' => 'kept', 'date_format' => 'Y-m-d']);
});

it('rejects unknown values and workspaces the operator does not administer', function (): void {
    $foreign = WorkspaceFactory::new()->createOne();

    Livewire::test(Settings::class)->fillForm(['timezone' => 'Mars/Olympus', 'date_format' => 'U'])
        ->call('save')->assertHasFormErrors(['timezone', 'date_format']);
    Livewire::test(Settings::class)->fillForm(['workspace_id' => $foreign->id])
        ->call('save')->assertHasFormErrors(['workspace_id']);

    expect($foreign->refresh()->settings)->toBeNull();
});

it('is closed to whoever is not an administrator', function (): void {
    $this->get(Settings::getUrl())->assertOk();

    $this->actingAs(Operators::in($this->workspaceId, WorkspaceRole::Agent))->get(Settings::getUrl())->assertForbidden();
});
