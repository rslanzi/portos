<?php

declare(strict_types=1);

use App\Models\User;
use Livewire\Livewire;
use Filament\Auth\Pages\Login;
use Database\Factories\UserFactory;
use App\Domain\Workspaces\Queries\WorkspaceMemberships;
use App\Domain\Workspaces\Database\Factories\WorkspaceFactory;
use App\Domain\Workspaces\Database\Factories\WorkspaceMemberFactory;

mutates(WorkspaceMemberships::class);

it('logs a workspace member into the back office', function (): void {
    $user = UserFactory::new()->create();
    WorkspaceMemberFactory::new()->for($user)->create();

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticatedAs($user);
});

it('forbids the back office to users without an active workspace', function (User $user): void {
    $this->actingAs($user)->get('/admin')->assertForbidden();
})->with([
    'no membership' => fn (): User => UserFactory::new()->create(),
    'inactive workspace' => function (): User {
        $user = UserFactory::new()->create();
        WorkspaceMemberFactory::new()->for($user)->for(WorkspaceFactory::new()->inactive())->create();

        return $user;
    },
]);
