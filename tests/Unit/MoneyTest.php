<?php

use SkyHacker\LaravelPayments\Support\Money;

it('converts major amounts in NGN to kobo minor units accurately', function (): void {
    $money = Money::fromMajor(15000, 'NGN');

    expect($money->minorAmount)->toBe(1500000)
        ->and($money->currency)->toBe('NGN')
        ->and($money->toMajorString())->toBe('15000.00');
});

it('handles zero-decimal and three-decimal currencies properly', function (): void {
    $jpy = Money::fromMajor(500, 'jpy');
    $bhd = Money::fromMajor('12.345', 'BHD');

    expect($jpy->minorAmount)->toBe(500)
        ->and($jpy->toMajorString())->toBe('500')
        ->and($bhd->minorAmount)->toBe(12345)
        ->and($bhd->toMajorString())->toBe('12.345');
});

it('rejects fractional precision that would be lost in minor units', function (): void {
    expect(fn () => Money::fromMajor('1.234', 'USD'))->toThrow(InvalidArgumentException::class, 'more decimal places')
        ->and(fn () => Money::fromMajor('500.1', 'JPY'))->toThrow(InvalidArgumentException::class, 'more decimal places')
        ->and(fn () => Money::fromMajor(1.005, 'USD'))->toThrow(InvalidArgumentException::class, 'more decimal places')
        ->and(Money::fromMajor('1.2300', 'USD')->minorAmount)->toBe(123);
});

it('rejects negative amounts and invalid currency codes', function (): void {
    expect(fn () => new Money(-100, 'NGN'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => new Money(100, 'INVALID'))->toThrow(InvalidArgumentException::class);
});