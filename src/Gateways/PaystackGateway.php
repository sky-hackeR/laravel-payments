<?php

namespace SkyHacker\LaravelPayments\Gateways;

use SkyHacker\LaravelPayments\Exceptions\GatewayException;

class PaystackGateway extends AbstractGateway
{
    public function getName(): string
    {
        return 'paystack';
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws GatewayException
     */
    public function initialize(array $payload): array
    {
        $response = $this->http->post(
            gateway: $this->getName(),
            baseUrl: (string) $this->getConfigValue('base_url', 'https://api.paystack.co'),
            uri: '/transaction/initialize',
            payload: $payload,
            headers: $this->headers(),
        )->throwIfFailed($this->getName(), 'Failed to initialize Paystack transaction.');

        $this->throwIfProviderRejected(
            data_get($response->body, 'status') === true,
            $response->body,
            'Failed to initialize Paystack transaction.',
        );

        return $response->body;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws GatewayException
     */
    public function verify(string $reference): array
    {
        $response = $this->http->get(
            gateway: $this->getName(),
            baseUrl: (string) $this->getConfigValue('base_url', 'https://api.paystack.co'),
            uri: '/transaction/verify/' . rawurlencode($reference),
            headers: $this->headers(),
        )->throwIfFailed($this->getName(), 'Failed to verify Paystack transaction.');

        $this->throwIfProviderRejected(
            data_get($response->body, 'status') === true,
            $response->body,
            'Failed to verify Paystack transaction.',
        );

        return $response->body;
    }

    /**
     * @return array<string, string>
     */
    protected function headers(): array
    {
        $secretKey = (string) $this->getConfigValue('secret_key', '');

        if ($secretKey === '') {
            throw new GatewayException($this->getName(), 'Paystack secret key is not configured.');
        }

        return [
            'Authorization' => 'Bearer ' . $secretKey,
        ];
    }
}