<?php

namespace SkyHacker\LaravelPayments\DTOs;

use InvalidArgumentException;
use SkyHacker\LaravelPayments\Support\Money;

class PaymentRequest
{
    /**
     * @param  array<string, mixed>  $metadata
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
    ) {
        if (trim($this->email) === '' || ! filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('A valid customer email address is required.');
        }

        if (trim($this->reference) === '') {
            throw new InvalidArgumentException('A transaction reference is required.');
        }
    }

    public static function make(): Builder
    {
        return new Builder();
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
        ];
    }
}

final class Builder
{
    private ?string $email = null;

    private ?Money $money = null;

    private ?string $reference = null;

    private ?string $callbackUrl = null;

    private ?string $customerName = null;

    private ?string $phone = null;

    private ?string $description = null;

    /**
     * @var array<string, mixed>
     */
    private array $metadata = [];

    public function email(string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function amount(int|float|string|Money $amount, string $currency = 'NGN'): self
    {
        $this->money = $amount instanceof Money
            ? $amount
            : Money::fromMajor($amount, $currency);

        return $this;
    }

    public function minorAmount(int $minorAmount, string $currency = 'NGN'): self
    {
        $this->money = Money::fromMinor($minorAmount, $currency);

        return $this;
    }

    public function reference(string $reference): self
    {
        $this->reference = $reference;

        return $this;
    }

    public function callbackUrl(?string $callbackUrl): self
    {
        $this->callbackUrl = $callbackUrl;

        return $this;
    }

    public function customerName(?string $customerName): self
    {
        $this->customerName = $customerName;

        return $this;
    }

    public function phone(?string $phone): self
    {
        $this->phone = $phone;

        return $this;
    }

    public function description(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function metadata(array $metadata): self
    {
        $this->metadata = $metadata;

        return $this;
    }

    public function build(): PaymentRequest
    {
        if ($this->email === null) {
            throw new InvalidArgumentException('PaymentRequest requires an email address.');
        }

        if ($this->money === null) {
            throw new InvalidArgumentException('PaymentRequest requires an amount.');
        }

        if ($this->reference === null) {
            throw new InvalidArgumentException('PaymentRequest requires a reference.');
        }

        return new PaymentRequest(
            email: $this->email,
            money: $this->money,
            reference: $this->reference,
            callbackUrl: $this->callbackUrl,
            customerName: $this->customerName,
            phone: $this->phone,
            description: $this->description,
            metadata: $this->metadata,
        );
    }
}