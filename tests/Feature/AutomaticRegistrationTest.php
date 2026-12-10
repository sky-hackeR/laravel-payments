<?php

use Illuminate\Support\Facades\Artisan;
use SkyHacker\LaravelPayments\Facades\Payment;
use SkyHacker\LaravelPayments\Gateways\PaystackGateway;
use SkyHacker\LaravelPayments\PaymentServiceProvider;
use SkyHacker\LaravelPayments\Tests\Fixtures\AutoRegisteredGateway;

it('automatically registers enabled built-in and custom gateway classes', function (): void {
    config()->set('payments.gateways.paystack.enabled', 'true');
    config()->set('payments.gateways.acme', [
        'enabled' => true,
        'driver' => AutoRegisteredGateway::class,
    ]);
    config()->set('payments.gateways.disabled_acme', [
        'enabled' => 'false',
        'driver' => AutoRegisteredGateway::class,
    ]);

    (new PaymentServiceProvider($this->app))->boot();

    expect(Payment::gateway('paystack'))->toBeInstanceOf(PaystackGateway::class)
        ->and(Payment::gateway('acme'))->toBeInstanceOf(AutoRegisteredGateway::class)
        ->and(Payment::hasGateway('disabled_acme'))->toBeFalse();
});

it('reports enabled and registered gateways with the status command', function (): void {
    config()->set('payments.gateways.paystack.enabled', true);

    (new PaymentServiceProvider($this->app))->boot();

    expect(Artisan::call('payments:status'))->toBe(0);

    $output = Artisan::output();

    expect($output)->toContain('paystack')
        ->and($output)->toContain('Registered')
        ->and($output)->toContain('yes');
});

it('fails clearly when an enabled custom gateway has no valid driver class', function (): void {
    config()->set('payments.gateways.invalid', [
        'enabled' => true,
        'driver' => stdClass::class,
    ]);

    expect(fn () => (new PaymentServiceProvider($this->app))->boot())
        ->toThrow(InvalidArgumentException::class, 'must configure a class implementing');
});
