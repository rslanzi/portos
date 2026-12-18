<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Enums;

enum WorkspaceRole: string
{
    case Agent = 'agent';
    case DepartmentManager = 'department_manager';
    case Admin = 'admin';
}
