<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Actions;

use Illuminate\Support\Facades\DB;
use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Workspaces\Models\Workspace;
use App\Domain\Workspaces\DTO\DisplaySettings;
use App\Domain\Audit\Actions\RecordAuditAction;

final readonly class SaveWorkspaceSettingsAction
{
    public function __construct(private RecordAuditAction $audit) {}

    /** The caller authorises the operator on the workspace. Settings not listed here are kept. */
    public function execute(string $workspaceId, DisplaySettings $settings): void
    {
        DB::transaction(function () use ($workspaceId, $settings): void {
            $workspace = Workspace::query()->lockForUpdate()->findOrFail($workspaceId);
            $workspace->settings = [...$workspace->settings ?? [], 'timezone' => $settings->timezone, 'date_format' => $settings->dateFormat->value];
            $workspace->save();

            $this->audit->execute($workspace->id, AuditAction::WorkspaceSettingsSaved, 'workspace', $workspace->id);
        });
    }
}
