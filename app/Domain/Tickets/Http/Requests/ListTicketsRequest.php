<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Requests;

use Illuminate\Validation\Rule;
use App\Domain\Tickets\Enums\TicketState;
use Illuminate\Foundation\Http\FormRequest;
use App\Domain\Tickets\Http\Concerns\ReadsRequester;

final class ListTicketsRequest extends FormRequest
{
    use ReadsRequester;

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'filter.state' => ['nullable', Rule::enum(TicketState::class)],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ];
    }

    public function state(): ?TicketState
    {
        return $this->enum('filter.state', TicketState::class);
    }
}
