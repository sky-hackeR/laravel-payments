<?php

use Illuminate\Support\Facades\Http;
use SkyHacker\LaravelPayments\Exceptions\GatewayException;
use SkyHacker\LaravelPayments\Http\HttpClientFactory;

it('sends requests and parses successful responses using HttpClientFactory', function (): void {
    Http::fake([
        'https://api.example.test/v1/transactions' => Http::response([
            'status' => true,
            'data' => [
                'reference' => 'TXN-100',
            ],
        ], 200),
    ]);

    $factory = new HttpClientFactory($this->app['config']);
    $response = $factory->post(
        gateway: 'paystack',
        baseUrl: 'https://api.example.test',
        uri: '/v1/transactions',
        payload: ['reference' => 'TXN-100'],
        headers: ['Authorization' => 'Bearer sk_test_123'],
    );

    expect($response->successful())->toBeTrue()
        ->and($response->get('data.reference'))->toBe('TXN-100');
});

it('throws GatewayException when response fails and throwIfFailed is called', function (): void {
    Http::fake([
        'https://api.example.test/v1/verify/*' => Http::response([
            'message' => 'Invalid transaction reference',
        ], 404),
    ]);

    $factory = new HttpClientFactory($this->app['config']);
    $response = $factory->get('paystack', 'https://api.example.test', '/v1/verify/BAD-REF');

    expect(fn () => $response->throwIfFailed('paystack'))
        ->toThrow(GatewayException::class, 'Invalid transaction reference');
});