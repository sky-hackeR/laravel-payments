<?php

namespace SkyHacker\LaravelPayments\DTOs;

use InvalidArgumentException;
use SkyHacker\LaravelPayments\Support\Money;

class PaymentRequestBuilder
{
    private ?string $email = null;

    private ?Money $money = null;

    private ?string $reference = null;

    private ?string $callbackUrl = null;

    private ?string $customerName = null;

    private ?string $phone = null;

    private ?string $description = null;

    private ?string $cancelUrl = null;

    /**
     * @var array<string, mixed>
     */
    private array $metadata = [];

    /**
     * @var array<string, mixed>
     */
    private array $options = [];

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

    public function cancelUrl(?string $cancelUrl): self
    {
        $this->cancelUrl = $cancelUrl;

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

    /**
     * Provider-specific optional parameters for features not covered by the common request.
     *
     * @param  array<string, mixed>  $options
     */
    public function options(array $options): self
    {
        $this->options = $options;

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
            cancelUrl: $this->cancelUrl,
            options: $this->options,
        );
    }
}
