<?php

declare(strict_types=1);

namespace App\Domain\Applications\Actions;

use Illuminate\Support\Facades\DB;
use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Applications\Models\Category;
use App\Domain\Applications\Models\Application;
use App\Domain\Audit\Actions\RecordAuditAction;
use App\Domain\Applications\DTO\ApplicationData;

final readonly class SaveApplicationAction
{
    /** Stored data, shown to customers as written. */
    private const array DEFAULT_CATEGORIES = [
        'technical_support' => 'Assistenza tecnica',
        'bug_report' => 'Bug',
        'feature_request' => 'Nuova funzionalità',
        'commercial' => 'Commerciale',
        'billing' => 'Fatturazione/abbonamenti',
        'training' => 'Formazione',
        'other' => 'Altro',
    ];

    public function __construct(private RecordAuditAction $audit) {}

    /** A null application creates one, with the default categories. The workspace never changes. */
    public function execute(?Application $application, ApplicationData $data): Application
    {
        return DB::transaction(function () use ($application, $data): Application {
            $isNew = ! $application instanceof Application;

            if (! $application instanceof Application) {
                $application = new Application;
                $application->workspace_id = $data->workspaceId;
            }

            $application->name = $data->name;
            $application->slug = $data->slug;
            $application->active = $data->active;
            $application->config = [...$application->config ?? [], 'tenant_sharing' => $data->tenantSharing];
            $application->save();

            $pivot = ['workspace_id' => $application->workspace_id];
            $application->departments()->syncWithPivotValues($data->departmentIds, $pivot);
            $application->users()->syncWithPivotValues($data->userIds, $pivot);

            if ($isNew) {
                $this->createDefaultCategories($application);
            }

            $this->audit->execute($application->workspace_id, AuditAction::ProductSaved, 'product', $application->id);

            return $application;
        });
    }

    private function createDefaultCategories(Application $application): void
    {
        foreach (array_keys(self::DEFAULT_CATEGORIES) as $position => $key) {
            $category = new Category;
            $category->application_id = $application->id;
            $category->workspace_id = $application->workspace_id;
            $category->key = $key;
            $category->label = self::DEFAULT_CATEGORIES[$key];
            $category->sort_order = $position;
            $category->save();
        }
    }
}
