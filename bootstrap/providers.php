<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Domain\Audit\Providers\AuditServiceProvider;
use App\Domain\Tickets\Providers\TicketsServiceProvider;
use App\Domain\Customers\Providers\CustomersServiceProvider;
use App\Domain\Workspaces\Providers\WorkspacesServiceProvider;
use App\Domain\Applications\Providers\ApplicationsServiceProvider;
use App\Domain\Notifications\Providers\NotificationsServiceProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    WorkspacesServiceProvider::class,
    ApplicationsServiceProvider::class,
    CustomersServiceProvider::class,
    TicketsServiceProvider::class,
    NotificationsServiceProvider::class,
    AuditServiceProvider::class,
];
