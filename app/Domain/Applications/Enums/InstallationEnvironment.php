<?php

declare(strict_types=1);

namespace App\Domain\Applications\Enums;

enum InstallationEnvironment: string
{
    case Production = 'production';
    case Staging = 'staging';
    case Test = 'test';
}
