<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Domain\Customers\Http\Controllers\SyncIdentityController;
use App\Domain\Applications\Http\Middleware\ResolveInstallationScope;

Route::prefix('v1')
    ->name('v1.customers.')
    ->middleware(['auth:sanctum', ResolveInstallationScope::class, 'throttle:support', 'abilities:tickets:write'])
    ->group(function (): void {
        Route::put('identity', SyncIdentityController::class)->name('identity.sync');
    });
