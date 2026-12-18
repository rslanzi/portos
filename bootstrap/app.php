<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use App\Http\ApiErrorRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        then: function (): void {
            foreach (glob(base_path('app/Domain/*/Routes/web.php')) ?: [] as $routes) {
                Route::middleware('web')->group($routes);
            }

            foreach (glob(base_path('app/Domain/*/Routes/api.php')) ?: [] as $routes) {
                Route::middleware('api')->prefix('api')->name('api.')->group($routes);
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/admin/login');
        $middleware->alias(['abilities' => CheckAbilities::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(fn (Throwable $exception, Request $request): ?JsonResponse => $request->is('api/*')
            ? (new ApiErrorRenderer)->render($exception)
            : null);
    })->create();
