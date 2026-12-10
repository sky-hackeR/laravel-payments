<?php

use Illuminate\Support\Facades\Http;
use SkyHacker\LaravelPayments\DTOs\PaymentRequest;
use SkyHacker\LaravelPayments\DTOs\VerificationRequest;
use SkyHacker\LaravelPayments\Enums\PaymentStatus;
use SkyHacker\LaravelPayments\Exceptions\GatewayException;
use SkyHacker\LaravelPayments\Facades\Payment;
use SkyHacker\LaravelPayments\Gateways\FlutterwaveGateway;
use SkyHacker\LaravelPayments\Gateways\InterswitchGateway;
use SkyHacker\LaravelPayments\Gateways\MonnifyGateway;
use SkyHacker\LaravelPayments\Gateways\PaystackGateway;
use SkyHacker\LaravelPayments\Gateways\StripeGateway;

function paymentRequest(string $reference = 'ORDER-100'): PaymentRequest
{
    return PaymentRequest::make()
        ->email('customer@example.com')
        ->amount('1500.00', 'NGN')
        ->reference($reference)
        ->callbackUrl('https://merchant.test/payments/callback')
        ->customerName('Test Customer')
        ->description('Test order')
        ->metadata(['order_id' => 100])
        ->build();
}

it('initializes and verifies Paystack with normalized request and response DTOs', function (): void {
    config()->set('payments.gateways.paystack.secret_key', 'sk_test_local');
    Payment::registerGateway('paystack', PaystackGateway::class);

    Http::preventStrayRequests();
    Http::fake([
        'https://api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'data' => [
                'id' => 501,
                'reference' => 'ORDER-100',
                'authorization_url' => 'https://checkout.paystack.com/order-100',
            ],
        ]),
        'https://api.paystack.co/transaction/verify/ORDER-100' => Http::response([
            'status' => true,
            'data' => [
                'id' => 501,
                'reference' => 'ORDER-100',
                'status' => 'success',
                'amount' => 150000,
                'currency' => 'NGN',
            ],
        ]),
    ]);

    $initialized = Payment::initialize(paymentRequest(), 'paystack');
    $verified = Payment::verify(new VerificationRequest(
        reference: $initialized->reference,
        providerReference: $initialized->providerReference,
        money: $initialized->money,
    ), 'paystack');

    expect($initialized->reference)->toBe('ORDER-100')
        ->and($initialized->authorizationUrl)->toBe('https://checkout.paystack.com/order-100')
        ->and($initialized->status)->toBe(PaymentStatus::PENDING)
        ->and($initialized->money->minorAmount)->toBe(150000)
        ->and($verified->isSuccessful())->toBeTrue()
        ->and($verified->money->currency)->toBe('NGN');

    Http::assertSent(fn ($request): bool => $request->url() === 'https://api.paystack.co/transaction/initialize'
        && $request['amount'] === 150000
        && $request['reference'] === 'ORDER-100'
        && $request['callback_url'] === 'https://merchant.test/payments/callback'
    );
});

it('maps normalized Flutterwave requests and uses its provider ID for verification', function (): void {
    config()->set('payments.gateways.flutterwave.secret_key', 'FLWSECK_TEST');
    Payment::registerGateway('flutterwave', FlutterwaveGateway::class);

    Http::preventStrayRequests();
    Http::fake([
        'https://api.flutterwave.com/v3/payments' => Http::response([
            'status' => 'success',
            'data' => [
                'link' => 'https://checkout.flutterwave.com/order-100',
            ],
        ]),
        'https://api.flutterwave.com/v3/transactions/1001/verify' => Http::response([
            'status' => 'success',
            'data' => [
                'id' => 1001,
                'tx_ref' => 'ORDER-100',
                'status' => 'successful',
                'amount' => 1500,
                'currency' => 'NGN',
            ],
        ]),
    ]);

    $initialized = Payment::initialize(paymentRequest(), 'flutterwave');
    $verified = Payment::verify(new VerificationRequest(
        reference: $initialized->reference,
        providerReference: '1001',
        money: $initialized->money,
    ), 'flutterwave');

    expect($initialized->providerReference)->toBeNull()
        ->and($initialized->authorizationUrl)->toBe('https://checkout.flutterwave.com/order-100')
        ->and($verified->status)->toBe(PaymentStatus::SUCCESSFUL)
        ->and($verified->money->minorAmount)->toBe(150000);

    Http::assertSent(fn ($request): bool => $request->url() === 'https://api.flutterwave.com/v3/payments'
        && $request['tx_ref'] === 'ORDER-100'
        && (string) $request['amount'] === '1500.00'
        && $request['currency'] === 'NGN'
        && $request['redirect_url'] === 'https://merchant.test/payments/callback'
        && $request['customer']['email'] === 'customer@example.com'
    );
});

it('allows a Flutterwave hosted checkout link without an ID until verification', function (): void {
    config()->set('payments.gateways.flutterwave.secret_key', 'FLWSECK_TEST');
    Payment::registerGateway('flutterwave', FlutterwaveGateway::class);

    Http::preventStrayRequests();
    Http::fake([
        'https://api.flutterwave.com/v3/payments' => Http::response([
            'status' => 'success',
            'data' => ['link' => 'https://checkout.flutterwave.com/test'],
        ]),
    ]);

    $initialized = Payment::initialize(paymentRequest(), 'flutterwave');

    expect($initialized->providerReference)->toBeNull()
        ->and($initialized->authorizationUrl)->toBe('https://checkout.flutterwave.com/test');

    expect(fn () => Payment::verify(new VerificationRequest(
        reference: $initialized->reference,
        money: $initialized->money,
    ), 'flutterwave'))->toThrow(GatewayException::class, 'transaction ID');
});

it('maps the common payment request into a Stripe Checkout Session', function (): void {
    config()->set('payments.gateways.stripe.secret_key', 'sk_test_local');
    Payment::registerGateway('stripe', StripeGateway::class);

    Http::preventStrayRequests();
    Http::fake([
        'https://api.stripe.com/v1/checkout/sessions*' => function ($request) {
            return $request->method() === 'POST'
                ? Http::response([
                    'id' => 'cs_test_100',
                    'url' => 'https://checkout.stripe.com/test',
                ])
                : Http::response([
                    'id' => 'cs_test_100',
                    'status' => 'complete',
                    'payment_status' => 'paid',
                    'amount_total' => 150000,
                    'currency' => 'ngn',
                ]);
        },
    ]);

    $initialized = Payment::initialize(paymentRequest(), 'stripe');
    $verified = Payment::verify(new VerificationRequest(
        reference: $initialized->reference,
        money: $initialized->money,
        providerReference: $initialized->providerReference,
    ), 'stripe');

    expect($initialized->providerReference)->toBe('cs_test_100')
        ->and($initialized->authorizationUrl)->toBe('https://checkout.stripe.com/test')
        ->and($verified->status)->toBe(PaymentStatus::SUCCESSFUL)
        ->and($verified->money->minorAmount)->toBe(150000);

    Http::assertSent(fn ($request): bool => $request->method() === 'POST'
        && $request->url() === 'https://api.stripe.com/v1/checkout/sessions'
        && str_starts_with($request->header('Content-Type')[0] ?? '', 'application/x-www-form-urlencoded')
        && data_get($request->data(), 'line_items.0.price_data.unit_amount') === 150000
    );
});

it('maps the common payment request and provider reference for Monnify', function (): void {
    config()->set('payments.gateways.monnify', [
        'api_key' => 'MK_TEST_KEY',
        'secret_key' => 'monnify_secret',
        'contract_code' => '1234567890',
        'base_url' => 'https://sandbox.monnify.com',
    ]);
    Payment::registerGateway('monnify', MonnifyGateway::class);

    Http::preventStrayRequests();
    Http::fake([
        'https://sandbox.monnify.com/api/v1/auth/login' => Http::response([
            'requestSuccessful' => true,
            'responseBody' => ['accessToken' => 'monnify-token', 'expiresIn' => 3600],
        ]),
        'https://sandbox.monnify.com/api/v1/merchant/transactions/init-transaction' => Http::response([
            'requestSuccessful' => true,
            'responseBody' => [
                'transactionReference' => 'MNFY-100',
                'checkoutUrl' => 'https://checkout.monnify.com/test',
            ],
        ]),
        'https://sandbox.monnify.com/api/v2/transactions/MNFY-100' => Http::response([
            'requestSuccessful' => true,
            'responseBody' => [
                'transactionReference' => 'MNFY-100',
                'paymentStatus' => 'PAID',
                'amountPaid' => 1500,
            ],
        ]),
    ]);

    $initialized = Payment::initialize(paymentRequest(), 'monnify');
    $verified = Payment::verify(new VerificationRequest(
        reference: $initialized->reference,
        money: $initialized->money,
        providerReference: $initialized->providerReference,
    ), 'monnify');

    expect($initialized->providerReference)->toBe('MNFY-100')
        ->and($initialized->authorizationUrl)->toBe('https://checkout.monnify.com/test')
        ->and($verified->status)->toBe(PaymentStatus::SUCCESSFUL)
        ->and($verified->money->minorAmount)->toBe(150000);

    Http::assertSent(fn ($request): bool => $request->url() === 'https://sandbox.monnify.com/api/v1/merchant/transactions/init-transaction'
        && (string) $request['amount'] === '1500.00'
        && $request['customerEmail'] === 'customer@example.com'
        && $request['paymentReference'] === 'ORDER-100'
    );
});

it('maps the common payment request and minor-unit verification for Interswitch', function (): void {
    config()->set('payments.gateways.interswitch', [
        'merchant_code' => 'MERCHANT-1',
        'pay_item_id' => 'PAY-ITEM-1',
        'base_url' => 'https://sandbox.interswitchng.com',
    ]);
    Payment::registerGateway('interswitch', InterswitchGateway::class);

    Http::preventStrayRequests();
    Http::fake([
        'https://sandbox.interswitchng.com/paymentgateway/api/v1/paybill' => Http::response([
            'code' => '200',
            'reference' => 'ISW-100',
            'paymentUrl' => 'https://checkout.interswitch.test/ISW-100',
        ]),
        'https://sandbox.interswitchng.com/collections/api/v1/gettransaction*' => Http::response([
            'ResponseCode' => '00',
            'Amount' => 150000,
        ]),
    ]);

    $initialized = Payment::initialize(paymentRequest(), 'interswitch');
    $verified = Payment::verify(new VerificationRequest(
        reference: 'ISW-100',
        money: $initialized->money,
        providerReference: $initialized->providerReference,
    ), 'interswitch');

    expect($initialized->authorizationUrl)->toBe('https://checkout.interswitch.test/ISW-100')
        ->and($verified->status)->toBe(PaymentStatus::SUCCESSFUL)
        ->and($verified->money->minorAmount)->toBe(150000);

    Http::assertSent(fn ($request): bool => $request->url() === 'https://sandbox.interswitchng.com/paymentgateway/api/v1/paybill'
        && (string) $request['amount'] === '150000'
        && $request['currencyCode'] === '566'
    );
    Http::assertSent(fn ($request): bool => str_starts_with($request->url(), 'https://sandbox.interswitchng.com/collections/api/v1/gettransaction?')
        && (string) $request['amount'] === '150000'
    );
});
