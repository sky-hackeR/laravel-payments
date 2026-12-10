<?php

use Illuminate\Support\Facades\Http;
use SkyHacker\LaravelPayments\Exceptions\GatewayException;
use SkyHacker\LaravelPayments\Facades\Payment;
use SkyHacker\LaravelPayments\Gateways\PaystackGateway;

beforeEach(function (): void {
    Payment::registerGateway('paystack', PaystackGateway::class);

    config()->set('payments.gateways.paystack', [
        'secret_key' => 'sk_test_123456',
        'base_url' => 'https://api.paystack.co',
    ]);
});

it('resolves PaystackGateway from the Payment facade', function (): void {
    $gateway = Payment::gateway('paystack');

    expect($gateway)->toBeInstanceOf(PaystackGateway::class)
        ->and($gateway->getName())->toBe('paystack');
});

it('initializes a transaction with Paystack using bearer auth', function (): void {
    Http::fake([
        'https://api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'message' => 'Authorization URL created',
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/test123',
                'access_code' => 'ac_test_123',
                'reference' => 'REF-100',
            ],
        ], 200),
    ]);

    $response = Payment::gateway('paystack')->initialize([
        'email' => 'customer@example.com',
        'amount' => 1500000,
        'reference' => 'REF-100',
    ]);

    expect($response['data']['reference'])->toBe('REF-100')
        ->and($response['data']['authorization_url'])->toBe('https://checkout.paystack.com/test123');

    Http::assertSent(function ($request): bool {
        return $request->url() === 'https://api.paystack.co/transaction/initialize'
            && $request->hasHeader('Authorization', 'Bearer sk_test_123456')
            && $request['reference'] === 'REF-100';
    });
});

it('verifies a transaction with Paystack and throws GatewayException on failure', function (): void {
    Http::fake([
        'https://api.paystack.co/transaction/verify/REF-OK' => Http::response([
            'status' => true,
            'data' => [
                'reference' => 'REF-OK',
                'status' => 'success',
                'amount' => 1500000,
            ],
        ], 200),
        'https://api.paystack.co/transaction/verify/REF-BAD' => Http::response([
            'status' => false,
            'message' => 'Transaction reference not found',
        ], 404),
    ]);

    $verified = Payment::gateway('paystack')->verify('REF-OK');
    expect($verified['data']['status'])->toBe('success');

    expect(fn () => Payment::gateway('paystack')->verify('REF-BAD'))
        ->toThrow(GatewayException::class, 'Transaction reference not found');
});

it('throws when Paystack rejects a request in a successful HTTP response', function (): void {
    Http::fake([
        'https://api.paystack.co/transaction/initialize' => Http::response([
            'status' => false,
            'message' => 'Invalid transaction request',
        ], 200),
    ]);

    expect(fn () => Payment::gateway('paystack')->initialize(['reference' => 'REF-FAIL']))
        ->toThrow(GatewayException::class, 'Invalid transaction request');
});