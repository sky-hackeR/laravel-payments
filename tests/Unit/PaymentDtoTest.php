<?php

use SkyHacker\LaravelPayments\DTOs\PaymentRequest;
use SkyHacker\LaravelPayments\DTOs\PaymentResponse;
use SkyHacker\LaravelPayments\DTOs\VerificationResponse;
use SkyHacker\LaravelPayments\Enums\PaymentStatus;

it('builds a PaymentRequest fluently with minor-unit money', function (): void {
    $request = PaymentRequest::make()
        ->email('customer@example.com')
        ->amount(15000, 'NGN')
        ->reference('ORDER-001')
        ->callbackUrl('https://example.com/callback')
        ->build();

    expect($request->email)->toBe('customer@example.com')
        ->and($request->reference)->toBe('ORDER-001')
        ->and($request->money->minorAmount)->toBe(1500000)
        ->and($request->money->currency)->toBe('NGN');
});

it('normalizes PaymentResponse and VerificationResponse from arrays', function (): void {
    $init = PaymentResponse::fromArray([
        'reference' => 'ORDER-001',
        'provider_reference' => 'ps_ref_123',
        'authorization_url' => 'https://checkout.paystack.com/xyz',
        'status' => 'pending',
        'amount' => 1500000,
        'currency' => 'NGN',
        'gateway' => 'paystack',
    ]);

    $verify = VerificationResponse::fromArray([
        'reference' => 'ORDER-001',
        'provider_reference' => 'ps_ref_123',
        'status' => PaymentStatus::SUCCESSFUL,
        'amount' => 1500000,
        'currency' => 'NGN',
        'gateway' => 'paystack',
    ]);

    expect($init->status)->toBe(PaymentStatus::PENDING)
        ->and($init->money->minorAmount)->toBe(1500000)
        ->and($verify->isSuccessful())->toBeTrue();
});