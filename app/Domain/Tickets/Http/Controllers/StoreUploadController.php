<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Controllers;

use Illuminate\Http\JsonResponse;
use App\Domain\Tickets\Actions\StoreUploadAction;
use App\Domain\Tickets\Http\Requests\StoreUploadRequest;
use App\Domain\Tickets\Http\Resources\AttachmentResource;

final class StoreUploadController
{
    public function __invoke(StoreUploadRequest $request, StoreUploadAction $store): JsonResponse
    {
        $upload = $store->execute($request->requester()->identityId, $request->upload());

        return new AttachmentResource($upload)->response()->setStatusCode(201);
    }
}
