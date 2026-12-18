<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Jobs;

use Illuminate\Queue\Attributes\Tries;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\UniqueFor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use App\Domain\Notifications\Actions\SendDeliveryAction;
use App\Domain\Notifications\Actions\MarkDeliveryFailedAction;

#[Tries(3)]
#[UniqueFor(600)]
final class SendDeliveryJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public function __construct(public string $deliveryId) {}

    public function uniqueId(): string
    {
        return $this->deliveryId;
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(SendDeliveryAction $send): void
    {
        $send->execute($this->deliveryId);
    }

    public function failed(): void
    {
        app(MarkDeliveryFailedAction::class)->execute($this->deliveryId);
    }
}
