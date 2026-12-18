<?php

declare(strict_types=1);

namespace App\Domain\Applications\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Domain\Shared\DTO\InstallationScope;
use Symfony\Component\HttpFoundation\Response;
use App\Domain\Applications\Models\Installation;

/** Runs after auth:sanctum. The scope comes from the credential only, never from the request. */
final class ResolveInstallationScope
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $installation = $request->user();

        abort_unless($installation instanceof Installation && $installation->active, 401, 'Unauthenticated.');

        $application = $installation->application()->with('workspace')->firstOrFail();

        abort_unless($application->active && $application->workspace->active, 401, 'Unauthenticated.');

        $request->attributes->set('installationScope', new InstallationScope(
            $application->workspace_id,
            $application->id,
            $installation->id,
        ));

        return $next($request);
    }
}
