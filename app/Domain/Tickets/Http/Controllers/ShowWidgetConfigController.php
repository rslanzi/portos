<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Controllers;

use Illuminate\Http\JsonResponse;
use App\Domain\Applications\Models\Category;
use App\Domain\Tickets\Http\Requests\CustomerRequest;
use App\Domain\Applications\Queries\ApplicationSettings;
use App\Domain\Applications\Queries\ApplicationCategories;

final class ShowWidgetConfigController
{
    public function __invoke(CustomerRequest $request, ApplicationCategories $categories, ApplicationSettings $settings): JsonResponse
    {
        $applicationId = $request->scope()->applicationId;

        return new JsonResponse(['data' => [
            'categories' => $categories->activeOf($applicationId)->orderBy('sort_order')->get(['key', 'label'])
                ->map(fn (Category $category): array => ['key' => $category->key, 'label' => $category->label]),
            'tenant_sharing' => $settings->allowsTenantSharing($applicationId),
            'attachments' => [
                'max_files' => config()->integer('support.attachments.max_files'),
                'max_kilobytes' => config()->integer('support.attachments.max_kilobytes'),
            ],
        ]]);
    }
}
