<?php

namespace SkyHacker\LaravelPayments\DTOs;

use InvalidArgumentException;
use SkyHacker\LaravelPayments\Support\Money;

readonly class VerificationRequest
{
    public function __construct(
        public string $reference,
        public Money $money,
        public ?string $providerReference = null,
    ) {
        if (trim($this->reference) === '') {
            throw new InvalidArgumentException('A transaction reference is required for verification.');
        }
    }
}
