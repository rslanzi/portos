<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\DTO;

use App\Domain\Workspaces\Enums\DateFormat;

/** How the back office writes dates and times. Storage stays in UTC. */
final readonly class DisplaySettings
{
    public function __construct(public string $timezone, public DateFormat $dateFormat) {}
}
