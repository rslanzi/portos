<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Enums;

/** The date formats a workspace can choose; the value is the PHP format. */
enum DateFormat: string
{
    case DayMonthYear = 'd/m/Y';
    case MonthDayYear = 'm/d/Y';
    case YearMonthDay = 'Y-m-d';

    public function label(): string
    {
        return match ($this) {
            self::DayMonthYear => __('Day, month, year (31/12/2026)'),
            self::MonthDayYear => __('Month, day, year (12/31/2026)'),
            self::YearMonthDay => __('Year, month, day (2026-12-31)'),
        };
    }
}
