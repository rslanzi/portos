<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Domain\Tickets\Http\Concerns\ReadsRequester;

final class CustomerRequest extends FormRequest
{
    use ReadsRequester;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [];
    }
}
