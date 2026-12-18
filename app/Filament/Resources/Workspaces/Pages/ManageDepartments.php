<?php

declare(strict_types=1);

namespace App\Filament\Resources\Workspaces\Pages;

use Override;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use App\Domain\Workspaces\Models\Department;
use App\Filament\Resources\Workspaces\DepartmentResource;

final class ManageDepartments extends ManageRecords
{
    #[Override]
    protected static string $resource = DepartmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->createAnother(false)
                ->using(fn (array $data): Department => DepartmentResource::save(null, $data['workspace_id'], $data)),
        ];
    }
}
