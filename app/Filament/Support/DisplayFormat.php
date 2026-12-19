<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Models\User;
use App\Domain\Workspaces\DTO\DisplaySettings;
use App\Domain\Workspaces\Queries\WorkspaceDisplaySettings;

/** Dates as the signed-in operator reads them. Bound per request: every table cell asks. */
final class DisplayFormat
{
    /** @var array<int, DisplaySettings> */
    private array $loaded = [];

    public function __construct(private readonly WorkspaceDisplaySettings $settings) {}

    public function timezone(): string
    {
        return $this->current()->timezone;
    }

    public function dateTime(): string
    {
        return "{$this->current()->dateFormat->value} H:i";
    }

    public function dateTimeWithSeconds(): string
    {
        return "{$this->current()->dateFormat->value} H:i:s";
    }

    public function forget(): void
    {
        $this->loaded = [];
    }

    private function current(): DisplaySettings
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return $this->settings->of(null);
        }

        return $this->loaded[$user->id] ??= $this->settings->for($user);
    }
}
