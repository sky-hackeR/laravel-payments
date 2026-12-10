<?php

use SkyHacker\LaravelPayments\Facades\Payment;
use SkyHacker\LaravelPayments\Managers\PaymentManager;
use SkyHacker\LaravelPayments\Contracts\PaymentGatewayInterface;
use Illuminate\Contracts\Container\Container;

it('resolves the payment manager from the facade', function (): void {
    expect(Payment::getFacadeRoot())->toBeInstanceOf(PaymentManager::class);
});

it('registers a custom gateway factory through the manager', function (): void {
    Payment::registerGateway('custom', function (Container $app, array $config): PaymentGatewayInterface {
        return new class implements PaymentGatewayInterface
        {
            public function getName(): string
            {
                return 'custom';
            }

            public function initialize(array $payload): array
            {
                return $payload;
            }

            public function verify(string $reference): array
            {
                return ['reference' => $reference];
            }
        };
    });

    expect(Payment::hasGateway('custom'))->toBeTrue()
        ->and(Payment::registeredGateways())->toContain('custom')
        ->and(Payment::gateway('custom')->getName())->toBe('custom');
});