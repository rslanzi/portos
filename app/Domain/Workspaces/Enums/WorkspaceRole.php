<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Enums;

enum WorkspaceRole: string
{
    case Agent = 'agent';
    case DepartmentManager = 'department_manager';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Agent => __('Operator'),
            self::DepartmentManager => __('Department manager'),
            self::Admin => __('Administrator'),
        };
    }
}
