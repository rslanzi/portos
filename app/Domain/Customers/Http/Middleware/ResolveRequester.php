<?php

declare(strict_types=1);

namespace App\Domain\Customers\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Domain\Customers\DTO\Requester;
use App\Domain\Shared\DTO\InstallationScope;
use Symfony\Component\HttpFoundation\Response;
use App\Domain\Customers\Queries\SyncedIdentity;
use App\Domain\Customers\Exceptions\InactiveCustomerException;
use App\Domain\Customers\Exceptions\IdentityNotSyncedException;

/** Runs after ResolveInstallationScope. */
final readonly class ResolveRequester
{
    use ReadsExternalContext;

    public function __construct(private SyncedIdentity $identities) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $scope = $request->attributes->get('installationScope');
        abort_unless($scope instanceof InstallationScope, 500);
        $tenantId = $this->externalId($request, 'X-Support-Tenant-Id');

        $identity = $this->identities->find($scope->installationId, $tenantId, $this->userId($request))
            ?? throw IdentityNotSyncedException::make();

        if (! $identity->active || ! $identity->account->active) {
            throw InactiveCustomerException::make();
        }

        $request->attributes->set('requester', new Requester(
            $identity->id,
            $identity->customer_account_id,
            $scope->installationId,
            $tenantId !== null,
            $tenantId !== null && $request->header('X-Support-Tenant-View') === '1',
        ));

        return $next($request);
    }
}
