<?php

use SkyHacker\LaravelPayments\Enums\PaymentStatus;

it('exposes expected normalized payment statuses', function (): void {
    expect(PaymentStatus::SUCCESSFUL->value)->toBe('successful')
        ->and(PaymentStatus::PENDING->value)->toBe('pending')
        ->and(PaymentStatus::FAILED->value)->toBe('failed');
});