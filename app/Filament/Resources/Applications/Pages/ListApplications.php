<?php

declare(strict_types=1);

namespace App\Filament\Resources\Applications\Pages;

use Override;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use App\Filament\Resources\Applications\ApplicationResource;

final class ListApplications extends ListRecords
{
    #[Override]
    protected static string $resource = ApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
