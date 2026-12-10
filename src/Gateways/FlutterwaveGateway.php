<?php

namespace SkyHacker\LaravelPayments\Gateways;

use SkyHacker\LaravelPayments\Exceptions\GatewayException;

class FlutterwaveGateway extends AbstractGateway
{
    public function getName(): string
    {
        return 'flutterwave';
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
            baseUrl: (string) $this->getConfigValue('base_url', 'https://api.flutterwave.com/v3'),
            uri: '/payments',
            payload: $payload,
            headers: $this->headers(),
        )->throwIfFailed($this->getName(), 'Failed to initialize Flutterwave transaction.');

        $this->throwIfProviderRejected(
            data_get($response->body, 'status') === 'success',
            $response->body,
            'Failed to initialize Flutterwave transaction.',
        );

        return $response->body;
    }

    /**
     * Flutterwave verifies by the numeric transaction ID returned in `data.id`.
     *
     * @return array<string, mixed>
     *
     * @throws GatewayException
     */
    public function verify(string $reference): array
    {
        if (! ctype_digit($reference)) {
            throw new GatewayException(
                $this->getName(),
                'Flutterwave verification requires the transaction ID returned in data.id.',
            );
        }

        $response = $this->http->get(
            gateway: $this->getName(),
            baseUrl: (string) $this->getConfigValue('base_url', 'https://api.flutterwave.com/v3'),
            uri: '/transactions/' . rawurlencode($reference) . '/verify',
            headers: $this->headers(),
        )->throwIfFailed($this->getName(), 'Failed to verify Flutterwave transaction.');

        $this->throwIfProviderRejected(
            data_get($response->body, 'status') === 'success',
            $response->body,
            'Failed to verify Flutterwave transaction.',
        );

        return $response->body;
    }

    /**
     * @return array<string, string>
     */
    private function headers(): array
    {
        return ['Authorization' => 'Bearer ' . $this->requireConfigValue('secret_key')];
    }
}
