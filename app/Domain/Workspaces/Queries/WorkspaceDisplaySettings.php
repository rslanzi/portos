<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Queries;

use App\Models\User;
use App\Domain\Workspaces\Enums\DateFormat;
use App\Domain\Workspaces\Models\Workspace;
use App\Domain\Workspaces\DTO\DisplaySettings;

/** A workspace's display settings, completed with the installation defaults. */
final readonly class WorkspaceDisplaySettings
{
    public function __construct(private WorkspaceMemberships $memberships) {}

    public function of(?Workspace $workspace): DisplaySettings
    {
        $timezone = $workspace?->settings['timezone'] ?? null;
        $format = $workspace?->settings['date_format'] ?? null;

        return new DisplaySettings(
            is_string($timezone) ? $timezone : config()->string('app.display_timezone'),
            (is_string($format) ? DateFormat::tryFrom($format) : null) ?? DateFormat::DayMonthYear,
        );
    }

    /** An operator of several workspaces reads dates as in the first one they joined. */
    public function for(User $user): DisplaySettings
    {
        $membership = $this->memberships->for($user)->with('workspace')->orderBy('id')->first();

        return $this->of($membership?->workspace);
    }
}
