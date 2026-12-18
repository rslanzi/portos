<?php

declare(strict_types=1);

use Tests\Support\Operators;
use Database\Factories\UserFactory;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Audit\Contracts\AuditScopeContract;
use App\Domain\Workspaces\Database\Factories\WorkspaceFactory;

it('grants the audit of the workspaces a user administers, and nothing else', function (): void {
    $workspace = WorkspaceFactory::new()->createOne();
    $scope = app(AuditScopeContract::class);

    expect($scope->workspaceIdsVisibleTo(Operators::in($workspace->id)))->toBe([$workspace->id])
        ->and($scope->workspaceIdsVisibleTo(Operators::in($workspace->id, WorkspaceRole::Agent)))->toBe([])
        ->and($scope->workspaceIdsVisibleTo(UserFactory::new()->createOne()))->toBe([]);
});
