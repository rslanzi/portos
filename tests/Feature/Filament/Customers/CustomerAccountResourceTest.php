<?php

declare(strict_types=1);

use Livewire\Livewire;
use Tests\Support\Operators;
use Tests\Support\SaasClient;
use Filament\Actions\Testing\TestAction;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Customers\Actions\SetCustomerAccountActiveAction;
use App\Filament\Resources\Customers\Pages\ListCustomerAccounts;

mutates(SetCustomerAccountActiveAction::class);

it('lists own customers and lets only an admin disable them', function (): void {
    $saas = SaasClient::create();
    $account = $saas->identity('1', 'a')->account;
    $foreign = SaasClient::create()->identity('1')->account;
    $workspaceId = $saas->installation->application->workspace_id;
    $this->actingAs(Operators::in($workspaceId));

    Livewire::test(ListCustomerAccounts::class)
        ->assertCanSeeTableRecords([$account])->assertCanNotSeeTableRecords([$foreign])
        ->callAction(TestAction::make('toggle')->table($account));

    expect($account->refresh()->active)->toBeFalse();

    $agent = Operators::in($workspaceId, WorkspaceRole::Agent);
    $saas->installation->application->users()->attach($agent, ['workspace_id' => $workspaceId]);
    $this->actingAs($agent);
    Livewire::test(ListCustomerAccounts::class)->assertCanSeeTableRecords([$account])->assertActionHidden(TestAction::make('toggle')->table($account));
});
