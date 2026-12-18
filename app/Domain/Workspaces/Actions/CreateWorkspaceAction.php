<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Actions;

use Illuminate\Support\Facades\DB;
use App\Domain\Workspaces\Models\Workspace;
use App\Domain\Workspaces\Enums\WorkspaceRole;

final readonly class CreateWorkspaceAction
{
    public function __construct(private AddOperatorAction $addOperator) {}

    /** A workspace is born with its administrator. An existing account keeps its password. */
    public function execute(string $name, string $slug, string $adminName, string $adminEmail, string $adminPassword): Workspace
    {
        return DB::transaction(function () use ($name, $slug, $adminName, $adminEmail, $adminPassword): Workspace {
            $workspace = new Workspace;
            $workspace->name = $name;
            $workspace->slug = $slug;
            $workspace->save();

            $this->addOperator->execute($workspace->id, $adminName, $adminEmail, $adminPassword, WorkspaceRole::Admin);

            return $workspace;
        });
    }
}
