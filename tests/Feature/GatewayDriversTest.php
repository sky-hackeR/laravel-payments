<?php

use Illuminate\Support\Facades\Http;
use SkyHacker\LaravelPayments\Exceptions\GatewayException;
use SkyHacker\LaravelPayments\Facades\Payment;
use SkyHacker\LaravelPayments\Gateways\FlutterwaveGateway;
use SkyHacker\LaravelPayments\Gateways\InterswitchGateway;
use SkyHacker\LaravelPayments\Gateways\MonnifyGateway;
use SkyHacker\LaravelPayments\Gateways\StripeGateway;
use SkyHacker\LaravelPayments\PaymentServiceProvider;

it('keeps built-in gateways opt-in until registered by the provider or application', function (): void {
    expect(Payment::hasGateway('flutterwave'))->toBeFalse()
        ->and(Payment::hasGateway('stripe'))->toBeFalse()
        ->and(Payment::hasGateway('monnify'))->toBeFalse()
        ->and(Payment::hasGateway('interswitch'))->toBeFalse();
});

it('registers only built-in gateways enabled in configuration', function (): void {
    config()->set('payments.gateways.flutterwave.enabled', true);

    (new PaymentServiceProvider($this->app))->boot();

    expect(Payment::hasGateway('flutterwave'))->toBeTrue()
        ->and(Payment::hasGateway('stripe'))->toBeFalse()
        ->and(Payment::gateway('flutterwave'))->toBeInstanceOf(FlutterwaveGateway::class);
});

it('initializes and verifies a Flutterwave transaction', function (): void {
    config()->set('payments.gateways.flutterwave.secret_key', 'FLWSECK_TEST');
    Payment::registerGateway('flutterwave', FlutterwaveGateway::class);

    Http::fake([
        'https://api.flutterwave.com/v3/payments' => Http::response([
            'status' => 'success',
            'data' => ['id' => 1001, 'link' => 'https://checkout.flutterwave.com/test'],
        ]),
        'https://api.flutterwave.com/v3/transactions/1001/verify' => Http::response([
            'status' => 'success',
            'data' => ['id' => 1001, 'status' => 'successful'],
        ]),
    ]);

    $gateway = Payment::gateway('flutterwave');
    $initialized = $gateway->initialize(['tx_ref' => 'ORDER-1', 'amount' => 500]);
    $verified = $gateway->verify('1001');

    expect($initialized['data']['id'])->toBe(1001)
        ->and($verified['data']['status'])->toBe('successful');

    Http::assertSent(fn ($request): bool =>
        $request->url() === 'https://api.flutterwave.com/v3/payments'
        && $request->hasHeader('Authorization', 'Bearer FLWSECK_TEST')
        && $request['tx_ref'] === 'ORDER-1'
    );
});

it('requires a Flutterwave transaction ID for verification', function (): void {
    config()->set('payments.gateways.flutterwave.secret_key', 'FLWSECK_TEST');
    Payment::registerGateway('flutterwave', FlutterwaveGateway::class);

    expect(fn () => Payment::gateway('flutterwave')->verify('ORDER-1'))
        ->toThrow(GatewayException::class, 'transaction ID');
});

it('creates and retrieves Stripe Checkout Sessions using form encoding', function (): void {
    config()->set('payments.gateways.stripe.secret_key', 'sk_test_123');
    Payment::registerGateway('stripe', StripeGateway::class);

    Http::fake([
        'https://api.stripe.com/v1/checkout/sessions*' => Http::response([
            'id' => 'cs_test_123',
            'url' => 'https://checkout.stripe.com/test',
        ]),
    ]);

    $gateway = Payment::gateway('stripe');
    $session = $gateway->initialize([
        'mode' => 'payment',
        'success_url' => 'https://merchant.test/success',
        'line_items' => [
            ['price' => 'price_test', 'quantity' => 1],
        ],
    ]);
    $retrieved = $gateway->verify('cs_test_123');

    expect($session['id'])->toBe('cs_test_123')
        ->and($retrieved['url'])->toBe('https://checkout.stripe.com/test');

    Http::assertSent(fn ($request): bool =>
        $request->url() === 'https://api.stripe.com/v1/checkout/sessions'
        && str_starts_with($request->header('Content-Type')[0] ?? '', 'application/x-www-form-urlencoded')
        && $request->hasHeader('Authorization', 'Bearer sk_test_123')
        && data_get($request->data(), 'line_items.0.price') === 'price_test'
    );
});

it('authenticates with Monnify and reuses the access token', function (): void {
    config()->set('payments.gateways.monnify', [
        'api_key' => 'MK_TEST_KEY',
        'secret_key' => 'monnify_secret',
        'contract_code' => '1234567890',
        'base_url' => 'https://sandbox.monnify.com',
    ]);
    Payment::registerGateway('monnify', MonnifyGateway::class);

    Http::fake([
        'https://sandbox.monnify.com/api/v1/auth/login' => Http::response([
            'requestSuccessful' => true,
            'responseBody' => ['accessToken' => 'monnify-token', 'expiresIn' => 3600],
        ]),
        'https://sandbox.monnify.com/api/v1/merchant/transactions/init-transaction' => Http::response([
            'requestSuccessful' => true,
            'responseBody' => ['transactionReference' => 'MNFY-1', 'checkoutUrl' => 'https://checkout.test'],
        ]),
        'https://sandbox.monnify.com/api/v2/transactions/MNFY-1' => Http::response([
            'requestSuccessful' => true,
            'responseBody' => ['paymentStatus' => 'PAID'],
        ]),
    ]);

    $gateway = Payment::gateway('monnify');
    $initialized = $gateway->initialize([
        'amount' => 1000,
        'customerName' => 'Test Customer',
        'customerEmail' => 'customer@example.com',
        'paymentReference' => 'MNFY-1',
        'paymentDescription' => 'Test order',
        'currencyCode' => 'NGN',
    ]);
    $verified = $gateway->verify('MNFY-1');

    expect($initialized['responseBody']['transactionReference'])->toBe('MNFY-1')
        ->and($verified['responseBody']['paymentStatus'])->toBe('PAID');

    Http::assertSent(fn ($request): bool =>
        $request->url() === 'https://sandbox.monnify.com/api/v1/auth/login'
        && $request->hasHeader('Authorization', 'Basic ' . base64_encode('MK_TEST_KEY:monnify_secret'))
    );
    Http::assertSent(fn ($request): bool =>
        $request->url() === 'https://sandbox.monnify.com/api/v1/merchant/transactions/init-transaction'
        && $request->hasHeader('Authorization', 'Bearer monnify-token')
        && $request['contractCode'] === '1234567890'
    );
    Http::assertSentCount(3);
});

it('refreshes an expired Monnify token once after an unauthorized response', function (): void {
    config()->set('payments.gateways.monnify', [
        'api_key' => 'MK_TEST_KEY',
        'secret_key' => 'monnify_secret',
        'contract_code' => '1234567890',
        'base_url' => 'https://sandbox.monnify.com',
    ]);
    Payment::registerGateway('monnify', MonnifyGateway::class);

    Http::fake([
        'https://sandbox.monnify.com/api/v1/auth/login' => Http::sequence()
            ->push([
                'requestSuccessful' => true,
                'responseBody' => ['accessToken' => 'expired-token', 'expiresIn' => 3600],
            ])
            ->push([
                'requestSuccessful' => true,
                'responseBody' => ['accessToken' => 'fresh-token', 'expiresIn' => 3600],
            ]),
        'https://sandbox.monnify.com/api/v1/merchant/transactions/init-transaction' => Http::sequence()
            ->push(['message' => 'Unauthorized'], 401)
            ->push([
                'requestSuccessful' => true,
                'responseBody' => ['transactionReference' => 'MNFY-2'],
            ]),
    ]);

    $result = Payment::gateway('monnify')->initialize([
        'amount' => 1000,
        'customerName' => 'Test Customer',
        'customerEmail' => 'customer@example.com',
        'paymentReference' => 'MNFY-2',
        'paymentDescription' => 'Retry test',
        'currencyCode' => 'NGN',
    ]);

    expect($result['responseBody']['transactionReference'])->toBe('MNFY-2');

    Http::assertSent(fn ($request): bool =>
        $request->url() === 'https://sandbox.monnify.com/api/v1/merchant/transactions/init-transaction'
        && $request->hasHeader('Authorization', 'Bearer expired-token')
    );
    Http::assertSent(fn ($request): bool =>
        $request->url() === 'https://sandbox.monnify.com/api/v1/merchant/transactions/init-transaction'
        && $request->hasHeader('Authorization', 'Bearer fresh-token')
    );
    Http::assertSentCount(4);
});

it('creates and verifies Interswitch Paybill payments with the required amount', function (): void {
    config()->set('payments.gateways.interswitch', [
        'merchant_code' => 'MERCHANT-1',
        'pay_item_id' => 'PAY-ITEM-1',
        'base_url' => 'https://sandbox.interswitchng.com',
    ]);
    Payment::registerGateway('interswitch', InterswitchGateway::class);

    Http::fake([
        'https://sandbox.interswitchng.com/paymentgateway/api/v1/paybill' => Http::response([
            'code' => '200',
            'reference' => 'ISW-1',
            'paymentUrl' => 'https://checkout.interswitch.test/ISW-1',
        ]),
        'https://sandbox.interswitchng.com/collections/api/v1/gettransaction*' => Http::response([
            'ResponseCode' => '00',
            'Amount' => 2500,
        ]),
    ]);

    $gateway = Payment::gateway('interswitch');
    $initialized = $gateway->initialize([
        'email' => 'customer@example.com',
        'amount' => 2500,
        'reference' => 'ISW-1',
        'currency' => 'NGN',
        'callback_url' => 'https://merchant.test/callback',
    ]);
    $verified = $gateway->verifyWithContext('ISW-1', ['amount' => 2500]);

    expect($initialized['paymentUrl'])->toBe('https://checkout.interswitch.test/ISW-1')
        ->and($verified['ResponseCode'])->toBe('00');

    Http::assertSent(fn ($request): bool =>
        $request->url() === 'https://sandbox.interswitchng.com/paymentgateway/api/v1/paybill'
        && $request['merchantCode'] === 'MERCHANT-1'
        && $request['payableCode'] === 'PAY-ITEM-1'
        && $request['currencyCode'] === '566'
    );
    Http::assertSent(fn ($request): bool =>
        str_starts_with($request->url(), 'https://sandbox.interswitchng.com/collections/api/v1/gettransaction?')
        && $request['merchantcode'] === 'MERCHANT-1'
        && $request['transactionreference'] === 'ISW-1'
        && (string) $request['amount'] === '2500'
    );
});

it('requires the original amount to verify an Interswitch transaction', function (): void {
    config()->set('payments.gateways.interswitch.merchant_code', 'MERCHANT-1');
    Payment::registerGateway('interswitch', InterswitchGateway::class);

    expect(fn () => Payment::gateway('interswitch')->verify('ISW-1'))
        ->toThrow(GatewayException::class, 'verifyWithContext');

    expect(fn () => Payment::gateway('interswitch')->verifyWithContext('ISW-1', []))
        ->toThrow(GatewayException::class, 'positive integer amount');
});
