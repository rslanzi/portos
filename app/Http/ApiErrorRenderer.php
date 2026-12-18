<?php

declare(strict_types=1);

namespace App\Http;

use Throwable;
use Illuminate\Support\Str;
use Illuminate\Http\JsonResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use App\Domain\Shared\Exceptions\DomainException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/** The one error shape of the API. Messages never carry internals or reveal what exists. */
final class ApiErrorRenderer
{
    public function render(Throwable $exception): JsonResponse
    {
        [$status, $code, $message] = match (true) {
            $exception instanceof DomainException => [$exception->status(), $exception->errorCode(), $exception->getMessage()],
            $exception instanceof ValidationException => [422, 'validation.failed', $exception->getMessage()],
            $exception instanceof AuthenticationException => [401, 'unauthenticated', __('Unauthenticated.')],
            $exception instanceof HttpExceptionInterface => $this->http($exception->getStatusCode()),
            default => $this->http(500),
        };

        $body = ['code' => $code, 'message' => $message, 'request_id' => (string) Str::ulid()];

        if ($exception instanceof ValidationException) {
            $body['errors'] = $exception->errors();
        }

        $headers = $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [];

        return new JsonResponse($body, $status, [...$headers, 'X-Request-Id' => $body['request_id']]);
    }

    /** @return array{int, string, string} */
    private function http(int $status): array
    {
        return match ($status) {
            401 => [401, 'unauthenticated', __('Unauthenticated.')],
            403 => [403, 'forbidden', __('This action is not allowed.')],
            404 => [404, 'not_found', __('Not found.')],
            405 => [405, 'method_not_allowed', __('Method not allowed.')],
            429 => [429, 'too_many_requests', __('Too many requests.')],
            default => [$status, $status >= 500 ? 'server_error' : 'request_failed', __('The request could not be completed.')],
        };
    }
}
