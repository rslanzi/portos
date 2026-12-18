<?php

declare(strict_types=1);

namespace App\Filament\Resources\Applications\Pages;

use Override;
use Illuminate\Database\Eloquent\Model;
use Filament\Resources\Pages\EditRecord;
use App\Domain\Applications\Models\Application;
use App\Domain\Applications\Actions\SaveApplicationAction;
use App\Filament\Resources\Applications\ApplicationResource;

final class EditApplication extends EditRecord
{
    #[Override]
    protected static string $resource = ApplicationResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $application = $this->getRecord();
        abort_unless($application instanceof Application, 404);

        return [
            ...$data,
            'tenant_sharing' => ($application->config['tenant_sharing'] ?? false) === true,
            'department_ids' => $application->departments()->pluck('departments.id')->all(),
            'user_ids' => $application->users()->pluck('users.id')->all(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        abort_unless($record instanceof Application, 404);

        return app(SaveApplicationAction::class)->execute($record, ApplicationResource::data($data, $record->workspace_id));
    }
}
