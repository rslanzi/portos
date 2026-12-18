<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers\Pages;

use Override;
use Filament\Resources\Pages\ListRecords;
use App\Filament\Resources\Customers\CustomerAccountResource;

final class ListCustomerAccounts extends ListRecords
{
    #[Override]
    protected static string $resource = CustomerAccountResource::class;
}
