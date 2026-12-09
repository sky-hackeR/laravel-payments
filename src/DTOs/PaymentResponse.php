<?php

namespace SkyHacker\LaravelPayments\DTOs;

use SkyHacker\LaravelPayments\Enums\PaymentStatus;
use SkyHacker\LaravelPayments\Support\Money;

readonly class PaymentResponse
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $reference,
        public ?string $providerReference,
        public ?string $authorizationUrl,
        public PaymentStatus $status,
        public Money $money,
        public string $gateway,
        public array $raw = [],
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $status = $data['status'] instanceof PaymentStatus
            ? $data['status']
            : PaymentStatus::tryFrom((string) ($data['status'] ?? '')) ?? PaymentStatus::UNKNOWN;

        $currency = (string) ($data['currency'] ?? 'NGN');
        $rawMoney = $data['money'] ?? null;
        $money = $rawMoney instanceof Money
            ? $rawMoney
            : Money::fromMinor((int) ($data['amount'] ?? 0), $currency);

        return new self(
            reference: (string) ($data['reference'] ?? ''),
            providerReference: isset($data['provider_reference']) ? (string) $data['provider_reference'] : null,
            authorizationUrl: isset($data['authorization_url']) ? (string) $data['authorization_url'] : null,
            status: $status,
            money: $money,
            gateway: (string) ($data['gateway'] ?? ''),
            raw: is_array($data['raw'] ?? null) ? $data['raw'] : [],
        );
    }
}