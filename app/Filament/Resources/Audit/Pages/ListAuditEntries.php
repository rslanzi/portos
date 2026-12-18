<?php

declare(strict_types=1);

namespace App\Filament\Resources\Audit\Pages;

use Override;
use Filament\Resources\Pages\ListRecords;
use App\Filament\Resources\Audit\AuditEntryResource;

final class ListAuditEntries extends ListRecords
{
    #[Override]
    protected static string $resource = AuditEntryResource::class;
}
