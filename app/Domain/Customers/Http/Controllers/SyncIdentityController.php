<?php

declare(strict_types=1);

namespace App\Domain\Customers\Http\Controllers;

use Illuminate\Http\Response;
use App\Domain\Customers\Http\Requests\SyncIdentityRequest;
use App\Domain\Customers\Actions\ResolveExternalIdentityAction;

final class SyncIdentityController
{
    public function __invoke(SyncIdentityRequest $request, ResolveExternalIdentityAction $resolve): Response
    {
        $resolve->execute($request->toData());

        return response()->noContent();
    }
}
