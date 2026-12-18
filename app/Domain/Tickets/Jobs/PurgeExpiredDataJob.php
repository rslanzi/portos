<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Jobs;

use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\UniqueFor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use App\Domain\Tickets\Actions\PurgeExpiredDataAction;

#[UniqueFor(3600)]
final class PurgeExpiredDataJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public function handle(PurgeExpiredDataAction $action): void
    {
        $action->execute();
    }
}
