<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Actions;

use App\Domain\Notifications\Enums\DeliveryStatus;
use App\Domain\Notifications\Models\NotificationDelivery;

final readonly class MarkDeliveryFailedAction
{
    public function execute(string $deliveryId): void
    {
        $delivery = NotificationDelivery::query()->findOrFail($deliveryId);
        $delivery->status = DeliveryStatus::Failed;
        $delivery->save();
    }
}
