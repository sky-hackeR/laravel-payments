<?php

namespace SkyHacker\LaravelPayments\Gateways;

use SkyHacker\LaravelPayments\Exceptions\GatewayException;

class StripeGateway extends AbstractGateway
{
    public function getName(): string
    {
        return 'stripe';
    }

    /**
     * Creates a Stripe Checkout Session. Supply Stripe's Checkout Session parameters,
     * including mode, success_url, and line_items.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws GatewayException
     */
    public function initialize(array $payload): array
    {
        return $this->http->postForm(
            gateway: $this->getName(),
            baseUrl: (string) $this->getConfigValue('base_url', 'https://api.stripe.com'),
            uri: '/v1/checkout/sessions',
            payload: $payload,
            headers: $this->headers(),
        )->throwIfFailed($this->getName(), 'Failed to create Stripe Checkout Session.')->body;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws GatewayException
     */
    public function verify(string $reference): array
    {
        return $this->http->get(
            gateway: $this->getName(),
            baseUrl: (string) $this->getConfigValue('base_url', 'https://api.stripe.com'),
            uri: '/v1/checkout/sessions/' . rawurlencode($reference),
            headers: $this->headers(),
        )->throwIfFailed($this->getName(), 'Failed to retrieve Stripe Checkout Session.')->body;
    }

    /**
     * @return array<string, string>
     */
    private function headers(): array
    {
        return ['Authorization' => 'Bearer ' . $this->requireConfigValue('secret_key')];
    }
}
