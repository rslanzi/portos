<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Providers;

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use App\Domain\Workspaces\Listeners\RecordSignIn;

final class WorkspacesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');

        Event::listen(Login::class, RecordSignIn::class);
    }
}
