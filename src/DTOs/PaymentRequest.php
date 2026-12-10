<?php

namespace SkyHacker\LaravelPayments\DTOs;

use InvalidArgumentException;
use SkyHacker\LaravelPayments\Support\Money;

class PaymentRequest
{
    /**
     * @param  array<string, mixed>  $metadata
     * @param  array<string, mixed>  $options
     */
    public function __construct(
        public readonly string $email,
        public readonly Money $money,
        public readonly string $reference,
        public readonly ?string $callbackUrl = null,
        public readonly ?string $customerName = null,
        public readonly ?string $phone = null,
        public readonly ?string $description = null,
        public readonly array $metadata = [],
        public readonly ?string $cancelUrl = null,
        public readonly array $options = [],
    ) {
        if (trim($this->email) === '' || ! filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('A valid customer email address is required.');
        }

        if (trim($this->reference) === '') {
            throw new InvalidArgumentException('A transaction reference is required.');
        }
    }

    public static function make(): PaymentRequestBuilder
    {
        return new PaymentRequestBuilder;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'email' => $this->email,
            'amount' => $this->money->minorAmount,
            'currency' => $this->money->currency,
            'reference' => $this->reference,
            'callback_url' => $this->callbackUrl,
            'customer_name' => $this->customerName,
            'phone' => $this->phone,
            'description' => $this->description,
            'metadata' => $this->metadata,
            'cancel_url' => $this->cancelUrl,
            'options' => $this->options,
        ];
    }
}
