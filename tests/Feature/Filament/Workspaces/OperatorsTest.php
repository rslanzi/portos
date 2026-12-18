<?php

declare(strict_types=1);

use App\Models\User;
use Livewire\Livewire;
use Tests\Support\Operators;
use Filament\Actions\Testing\TestAction;
use App\Domain\Workspaces\Models\Department;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Workspaces\Models\WorkspaceMember;
use App\Domain\Workspaces\Actions\AddOperatorAction;
use App\Domain\Workspaces\Actions\RemoveOperatorAction;
use App\Domain\Workspaces\Actions\SaveDepartmentAction;
use App\Filament\Resources\Workspaces\OperatorResource;
use App\Domain\Workspaces\Exceptions\LastAdminException;
use App\Filament\Resources\Workspaces\Pages\ListOperators;
use App\Domain\Workspaces\Actions\ChangeOperatorRoleAction;
use App\Domain\Workspaces\Actions\EnsureAdminRemainsAction;
use App\Domain\Workspaces\Database\Factories\WorkspaceFactory;
use App\Filament\Resources\Workspaces\Pages\ManageDepartments;

mutates(AddOperatorAction::class, ChangeOperatorRoleAction::class, RemoveOperatorAction::class, EnsureAdminRemainsAction::class, SaveDepartmentAction::class);

beforeEach(function (): void {
    $this->workspace = WorkspaceFactory::new()->createOne();
    $this->admin = Operators::in($this->workspace->id);
    $this->actingAs($this->admin);
    $this->member = fn (User $user): WorkspaceMember => WorkspaceMember::query()->where('user_id', $user->id)->sole();
});

it('lists operators of administered workspaces only', function (): void {
    $foreign = Operators::in(WorkspaceFactory::new()->createOne()->id);

    Livewire::test(ListOperators::class)->assertCanSeeTableRecords([($this->member)($this->admin)])->assertCanNotSeeTableRecords([($this->member)($foreign)]);

    $this->actingAs(Operators::in($this->workspace->id, WorkspaceRole::Agent));
    $this->get(OperatorResource::getUrl('index'))->assertForbidden();
});

it('adds a new operator and attaches an existing account without changing it', function (): void {
    $existing = Operators::in(WorkspaceFactory::new()->createOne()->id);
    $password = $existing->password;
    $add = fn (string $email, ?string $secret) => Livewire::test(ListOperators::class)->callAction('create', [
        'workspace_id' => $this->workspace->id, 'name' => 'Nome', 'email' => $email, 'password' => $secret, 'role' => WorkspaceRole::Agent->value,
    ]);

    $add('new@example.test', 'una-password-lunga')->assertHasNoActionErrors();
    $add($existing->email, 'altra-password-lunga')->assertHasNoActionErrors();

    expect($existing->refresh()->password)->toBe($password)->and($existing->name)->not->toBe('Nome');
    $this->assertDatabaseCount('workspace_users', 4);
});

it('changes role and removes an operator but never the last admin', function (): void {
    $agent = Operators::in($this->workspace->id, WorkspaceRole::Agent);

    Livewire::test(ListOperators::class)
        ->callAction(TestAction::make('changeRole')->table(($this->member)($agent)), ['role' => WorkspaceRole::DepartmentManager->value]);
    expect(($this->member)($agent)->role)->toBe(WorkspaceRole::DepartmentManager);

    Livewire::test(ListOperators::class)->callAction(TestAction::make('remove')->table(($this->member)($agent)));
    $this->assertDatabaseMissing('workspace_users', ['user_id' => $agent->id]);

    app(RemoveOperatorAction::class)->execute(($this->member)($this->admin)->id);
})->throws(LastAdminException::class);

it('creates and edits departments with members of the workspace', function (): void {
    $agent = Operators::in($this->workspace->id, WorkspaceRole::Agent);

    Livewire::test(ManageDepartments::class)
        ->callAction('create', ['workspace_id' => $this->workspace->id, 'name' => 'Sviluppo', 'user_ids' => [$agent->id]])
        ->assertHasNoActionErrors();
    $department = Department::query()->sole();
    Livewire::test(ManageDepartments::class)
        ->callAction(TestAction::make('edit')->table($department), ['name' => 'Product', 'user_ids' => []])
        ->assertHasNoActionErrors();

    expect($department->refresh()->name)->toBe('Product')->and($department->users()->count())->toBe(0);
});
