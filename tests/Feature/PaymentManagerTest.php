<?php

use SkyHacker\LaravelPayments\Facades\Payment;
use SkyHacker\LaravelPayments\Managers\PaymentManager;

it('resolves the payment manager from the facade', function (): void {
    expect(Payment::getFacadeRoot())->toBeInstanceOf(PaymentManager::class);
});