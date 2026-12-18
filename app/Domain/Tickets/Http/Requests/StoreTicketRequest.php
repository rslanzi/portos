<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Requests;

use Illuminate\Validation\Rule;
use App\Domain\Tickets\Enums\TicketImpact;
use App\Domain\Tickets\DTO\IdempotencyData;
use Illuminate\Foundation\Http\FormRequest;
use App\Domain\Tickets\DTO\CreateTicketData;
use App\Domain\Tickets\Enums\TicketVisibility;
use App\Domain\Tickets\Http\Concerns\ReadsRequester;

final class StoreTicketRequest extends FormRequest
{
    use ReadsRequester;

    private const array CONTEXT_KEYS = ['module', 'route', 'app_version', 'correlation_id', 'browser'];

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $maxFiles = config()->integer('support.attachments.max_files');

        return [
            'idempotency_key' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:10000'],
            'impact' => ['nullable', Rule::enum(TicketImpact::class)],
            'visibility' => ['nullable', Rule::enum(TicketVisibility::class)],
            'upload_ids' => ['array', "max:{$maxFiles}"],
            'upload_ids.*' => ['string', 'distinct'],
            'context' => ['array'],
            'context.module' => ['string', 'max:100'],
            'context.route' => ['string', 'max:200', 'not_regex:/[?#]/'],
            'context.app_version' => ['string', 'max:50'],
            'context.correlation_id' => ['string', 'max:100'],
            'context.browser' => ['string', 'max:200'],
        ];
    }

    public function toData(): CreateTicketData
    {
        /** @var array<string, string> $context only the allow-listed keys that have rules */
        $context = array_intersect_key($this->array('context'), array_flip(self::CONTEXT_KEYS));

        return new CreateTicketData(
            $this->scope(),
            $this->requester(),
            $this->string('category')->toString(),
            $this->string('subject')->toString(),
            $this->string('message')->toString(),
            $this->enum('impact', TicketImpact::class),
            $this->enum('visibility', TicketVisibility::class) ?? TicketVisibility::Private,
            $context,
            $this->uploadIds(),
        );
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
