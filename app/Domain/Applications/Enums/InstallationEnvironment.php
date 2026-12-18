<?php

declare(strict_types=1);

namespace App\Domain\Applications\Enums;

enum InstallationEnvironment: string
{
    case Production = 'production';
    case Staging = 'staging';
    case Test = 'test';

    public function label(): string
    {
        return match ($this) {
            self::Production => __('Production'),
            self::Staging => __('Staging'),
            self::Test => __('Test'),
        };
    }
}
