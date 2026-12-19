<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Actions;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Builder;
use App\Domain\Tickets\DTO\IdempotencyData;
use App\Domain\Tickets\Models\IdempotencyKey;
use App\Domain\Customers\Models\ExternalIdentity;
use Illuminate\Database\UniqueConstraintViolationException;
use App\Domain\Tickets\Exceptions\IdempotencyConflictException;

final readonly class RunIdempotentlyAction
{
    /**
     * Runs $work at most once per key and returns the reference it produced, now or the first time.
     * Requests of one identity queue on its row, so a concurrent repeat waits for the first to commit or
     * roll back. Waiting on the unique index alone deadlocks the repeats when the first rolls back.
     *
     * @param  Closure(): string  $work
     */
    public function execute(IdempotencyData $data, Closure $work): string
    {
        $this->scoped($data)->where('expires_at', '<=', now())->delete();

        try {
            return DB::transaction(function () use ($data, $work): string {
                ExternalIdentity::query()->whereKey($data->identityId)->lockForUpdate()->value('id');

                $record = $this->reserve($data);
                $record->response_reference = $work();
                $record->save();

                return $record->response_reference;
            });
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            $record = $this->scoped($data)->first() ?? throw $uniqueConstraintViolationException;

            if ($record->request_hash !== $data->requestHash) {
                throw IdempotencyConflictException::make();
            }

            return (string) $record->response_reference;
        }
    }

    private function reserve(IdempotencyData $data): IdempotencyKey
    {
        $record = new IdempotencyKey;
        $record->installation_id = $data->installationId;
        $record->identity_id = $data->identityId;
        $record->operation = $data->operation;
        $record->key = $data->key;
        $record->request_hash = $data->requestHash;
        $record->expires_at = now()->addHours(config()->integer('support.idempotency_ttl_hours'));
        $record->save();

        return $record;
    }

    /** @return Builder<IdempotencyKey> */
    private function scoped(IdempotencyData $data): Builder
    {
        return IdempotencyKey::query()
            ->where('installation_id', $data->installationId)
            ->where('identity_id', $data->identityId)
            ->where('operation', $data->operation)
            ->where('key', $data->key);
    }
}
