<?php

namespace SkyHacker\LaravelPayments\Contracts;

interface PaymentGatewayInterface
{
    public function getName(): string;

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function initialize(array $payload): array;

    /**
     * @return array<string, mixed>
     */
    public function verify(string $reference): array;
}