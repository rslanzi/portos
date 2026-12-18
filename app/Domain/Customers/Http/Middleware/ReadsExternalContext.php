<?php

declare(strict_types=1);

namespace App\Domain\Customers\Http\Middleware;

use Illuminate\Http\Request;
use App\Domain\Customers\Exceptions\InvalidExternalIdException;

/** The context headers sent by the SaaS backend, the same for every verb. */
trait ReadsExternalContext
{
    private function externalId(Request $request, string $header): ?string
    {
        $value = $request->header($header);

        if ($value !== null && (trim($value) === '' || mb_strlen($value) > 255)) {
            throw InvalidExternalIdException::make();
        }

        return $value;
    }

    private function userId(Request $request): string
    {
        return $this->externalId($request, 'X-Support-User-Id') ?? throw InvalidExternalIdException::make();
    }
}
