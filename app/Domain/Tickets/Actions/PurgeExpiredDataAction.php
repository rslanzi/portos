<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Actions;

use Illuminate\Support\Facades\Storage;
use App\Domain\Tickets\Models\Attachment;
use Illuminate\Database\Eloquent\Collection;
use App\Domain\Tickets\Models\IdempotencyKey;

final readonly class PurgeExpiredDataAction
{
    /** Deletes unused uploads with their files, and old idempotency keys. */
    public function execute(): void
    {
        Attachment::query()->whereNull('message_id')->where('expires_at', '<=', now())->chunkById(100, function (Collection $uploads): void {
            foreach ($uploads as $upload) {
                Storage::disk('local')->delete($upload->storage_key);
                $upload->delete();
            }
        });

        IdempotencyKey::query()->where('expires_at', '<=', now())->delete();
    }
}
