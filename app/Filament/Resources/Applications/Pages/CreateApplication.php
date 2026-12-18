<?php

declare(strict_types=1);

namespace App\Filament\Resources\Applications\Pages;

use Override;
use Illuminate\Database\Eloquent\Model;
use Filament\Resources\Pages\CreateRecord;
use App\Domain\Applications\Actions\SaveApplicationAction;
use App\Filament\Resources\Applications\ApplicationResource;

final class CreateApplication extends CreateRecord
{
    #[Override]
    protected static string $resource = ApplicationResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(SaveApplicationAction::class)->execute(null, ApplicationResource::data($data, $data['workspace_id']));
    }
}
