<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Actions;

use Illuminate\Support\Facades\DB;
use App\Domain\Workspaces\Models\Department;

final readonly class SaveDepartmentAction
{
    /**
     * A null department creates one. The database rejects users who are not members of its workspace.
     *
     * @param  list<int>  $userIds
     */
    public function execute(?Department $department, string $workspaceId, string $name, array $userIds): Department
    {
        return DB::transaction(function () use ($department, $workspaceId, $name, $userIds): Department {
            if (! $department instanceof Department) {
                $department = new Department;
                $department->workspace_id = $workspaceId;
            }

            $department->name = $name;
            $department->save();
            $department->users()->syncWithPivotValues($userIds, ['workspace_id' => $department->workspace_id]);

            return $department;
        });
    }
}
