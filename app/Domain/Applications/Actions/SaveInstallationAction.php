<?php

declare(strict_types=1);

namespace App\Domain\Applications\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Applications\Models\Application;
use App\Domain\Audit\Actions\RecordAuditAction;
use App\Domain\Applications\Models\Installation;
use App\Domain\Applications\Enums\InstallationEnvironment;

final readonly class SaveInstallationAction
{
    public function __construct(private RecordAuditAction $audit) {}

    public function execute(Application $application, ?Installation $installation, string $externalKey, InstallationEnvironment $environment, bool $active): Installation
    {
        if (! $installation instanceof Installation) {
            $installation = new Installation;
            $installation->application_id = $application->id;
        }

        $installation->external_key = $externalKey;
        $installation->environment = $environment;
        $installation->active = $active;
        $installation->save();

        $this->audit->execute($application->workspace_id, AuditAction::InstallationSaved, 'installation', $installation->id);

        return $installation;
    }
}
