<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Override;
use Illuminate\Http\Request;
use Filament\Auth\MultiFactor\Http\Middleware\EnsureMultiFactorAuthenticationIsEnabled;

/**
 * Filament decides whether enrolment is required when it registers the routes. The panel always
 * declares it required, and the setting is read here, on each request.
 */
final class EnsureOperatorHasSecondFactor extends EnsureMultiFactorAuthenticationIsEnabled
{
    /** @param Closure(Request): mixed $next */
    #[Override]
    public function handle(Request $request, Closure $next): mixed
    {
        return config()->boolean('support.mfa_required') ? parent::handle($request, $next) : $next($request);
    }
}
