<?php

declare(strict_types=1);

use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Gate;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Workspaces\Policies\WorkspacePolicy;
use App\Domain\Workspaces\Policies\DepartmentPolicy;
use App\Domain\Workspaces\Database\Factories\WorkspaceFactory;
use App\Domain\Workspaces\Database\Factories\DepartmentFactory;
use App\Domain\Workspaces\Database\Factories\WorkspaceMemberFactory;

mutates(WorkspacePolicy::class, DepartmentPolicy::class);

it('limits workspace and department abilities to their own workspace', function (WorkspaceRole $role, bool $canUpdate): void {
    $user = UserFactory::new()->create();
    $own = WorkspaceFactory::new()->create();
    $other = WorkspaceFactory::new()->create();
    WorkspaceMemberFactory::new()->for($user)->for($own)->create(['role' => $role]);
    $gate = Gate::forUser($user);

    expect($gate->allows('view', $own))->toBeTrue()
        ->and($gate->allows('update', $own))->toBe($canUpdate)
        ->and($gate->allows('view', DepartmentFactory::new()->for($own)->create()))->toBeTrue()
        ->and($gate->allows('update', DepartmentFactory::new()->for($own)->create()))->toBe($canUpdate)
        ->and($gate->allows('view', $other))->toBeFalse()
        ->and($gate->allows('update', $other))->toBeFalse()
        ->and($gate->allows('view', DepartmentFactory::new()->for($other)->create()))->toBeFalse();
})->with([
    'agent' => [WorkspaceRole::Agent, false],
    'department manager' => [WorkspaceRole::DepartmentManager, false],
    'admin' => [WorkspaceRole::Admin, true],
]);
