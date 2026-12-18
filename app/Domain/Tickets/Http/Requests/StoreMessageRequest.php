<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Requests;

use App\Domain\Tickets\DTO\IdempotencyData;
use Illuminate\Foundation\Http\FormRequest;
use App\Domain\Tickets\DTO\CustomerMessageData;
use App\Domain\Tickets\Http\Concerns\ReadsRequester;

final class StoreMessageRequest extends FormRequest
{
    use ReadsRequester;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $maxFiles = config()->integer('support.attachments.max_files');

        return [
            'idempotency_key' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:10000'],
            'upload_ids' => ['array', "max:{$maxFiles}"],
            'upload_ids.*' => ['string', 'distinct'],
        ];
    }

    public function toData(string $ticketId): CustomerMessageData
    {
        return new CustomerMessageData($this->requester(), $ticketId, $this->string('message')->toString(), $this->uploadIds());
    }

    public function idempotency(string $operation): IdempotencyData
    {
        $payload = $this->safe()->except('idempotency_key');
        ksort($payload);

        return new IdempotencyData(
            $this->requester()->installationId,
            $this->requester()->identityId,
            $operation,
            $this->string('idempotency_key')->toString(),
            hash('sha256', (string) json_encode($payload)),
        );
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['idempotency_key' => $this->header('Idempotency-Key')]);
    }
}
