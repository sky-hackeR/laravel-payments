<?php

namespace SkyHacker\LaravelPayments\Tests\Fixtures;

use SkyHacker\LaravelPayments\Gateways\AbstractGateway;

class AutoRegisteredGateway extends AbstractGateway
{
    public function getName(): string
    {
        return 'acme';
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function initialize(array $payload): array
    {
        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    public function verify(string $reference): array
    {
        return ['reference' => $reference];
    }
}
