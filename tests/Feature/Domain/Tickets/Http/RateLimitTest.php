<?php

declare(strict_types=1);

use Tests\Support\SaasClient;

it('limits each user of each installation separately', function (): void {
    $first = SaasClient::create();
    $second = SaasClient::create();
    $first->identity('1');
    $second->identity('1');

    foreach (range(1, 120) as $ignored) {
        $this->getJson('/api/v1/tickets', $first->headers())->assertOk();
    }

    $this->getJson('/api/v1/tickets', $first->headers())
        ->assertTooManyRequests()->assertHeader('Retry-After')->assertJsonPath('code', 'too_many_requests');
    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/tickets', $second->headers())->assertOk();
});
