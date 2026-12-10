<?php

namespace SkyHacker\LaravelPayments\Gateways;

use SkyHacker\LaravelPayments\Exceptions\GatewayException;
use SkyHacker\LaravelPayments\Http\ApiResponse;

class MonnifyGateway extends AbstractGateway
{
    private ?string $accessToken = null;

    private int $accessTokenExpiresAt = 0;

    public function getName(): string
    {
        return 'monnify';
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws GatewayException
     */
    public function initialize(array $payload): array
    {
        $payload['contractCode'] ??= $this->requireConfigValue('contract_code');

        $response = $this->requestWithToken(fn (array $headers): ApiResponse => $this->http->post(
            gateway: $this->getName(),
            baseUrl: (string) $this->getConfigValue('base_url', 'https://sandbox.monnify.com'),
            uri: '/api/v1/merchant/transactions/init-transaction',
            payload: $payload,
            headers: $headers,
        ))->throwIfFailed($this->getName(), 'Failed to initialize Monnify transaction.');

        $this->throwIfProviderRejected(
            data_get($response->body, 'requestSuccessful') === true,
            $response->body,
            'Failed to initialize Monnify transaction.',
        );

        return $response->body;
    }

    /**
     * The Monnify transactionReference returned by initialization is used here.
     *
     * @return array<string, mixed>
     *
     * @throws GatewayException
     */
    public function verify(string $reference): array
    {
        $response = $this->requestWithToken(fn (array $headers): ApiResponse => $this->http->get(
            gateway: $this->getName(),
            baseUrl: (string) $this->getConfigValue('base_url', 'https://sandbox.monnify.com'),
            uri: '/api/v2/transactions/' . rawurlencode($reference),
            headers: $headers,
        ))->throwIfFailed($this->getName(), 'Failed to verify Monnify transaction.');

        $this->throwIfProviderRejected(
            data_get($response->body, 'requestSuccessful') === true,
            $response->body,
            'Failed to verify Monnify transaction.',
        );

        return $response->body;
    }

    /**
     * @return array<string, string>
     */
    private function bearerHeaders(): array
    {
        return ['Authorization' => 'Bearer ' . $this->getAccessToken()];
    }

    /**
     * @param  callable(array<string, string>): ApiResponse  $request
     */
    private function requestWithToken(callable $request): ApiResponse
    {
        $response = $request($this->bearerHeaders());

        if ($response->status !== 401) {
            return $response;
        }

        $this->accessToken = null;
        $this->accessTokenExpiresAt = 0;

        return $request($this->bearerHeaders());
    }

    private function getAccessToken(): string
    {
        if ($this->accessToken !== null && time() < $this->accessTokenExpiresAt) {
            return $this->accessToken;
        }

        $apiKey = $this->requireConfigValue('api_key');
        $secretKey = $this->requireConfigValue('secret_key');
        $response = $this->http->post(
            gateway: $this->getName(),
            baseUrl: (string) $this->getConfigValue('base_url', 'https://sandbox.monnify.com'),
            uri: '/api/v1/auth/login',
            headers: [
                'Authorization' => 'Basic ' . base64_encode($apiKey . ':' . $secretKey),
            ],
        )->throwIfFailed($this->getName(), 'Failed to authenticate with Monnify.');

        $this->throwIfProviderRejected(
            data_get($response->body, 'requestSuccessful') === true,
            $response->body,
            'Failed to authenticate with Monnify.',
        );

        $token = data_get($response->body, 'responseBody.accessToken');

        if (! is_string($token) || $token === '') {
            throw new GatewayException($this->getName(), 'Monnify authentication response did not contain an access token.');
        }

        $expiresIn = (int) data_get($response->body, 'responseBody.expiresIn', 3600);
        $this->accessToken = $token;
        $this->accessTokenExpiresAt = time() + max(0, $expiresIn - 60);

        return $this->accessToken;
    }
}
