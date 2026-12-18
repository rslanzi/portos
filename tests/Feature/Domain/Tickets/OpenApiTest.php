<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

it('documents every API endpoint', function (): void {
    $contract = (string) file_get_contents(base_path('docs/openapi.yaml'));
    $paths = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route): bool => str_starts_with($route->uri(), 'api/v1/'))
        ->map(fn ($route): string => mb_substr($route->uri(), mb_strlen('api/v1')));

    expect($paths)->not->toBeEmpty()
        ->and($paths->reject(fn (string $path): bool => str_contains($contract, "\n  {$path}:\n"))->values()->all())->toBe([]);
});
