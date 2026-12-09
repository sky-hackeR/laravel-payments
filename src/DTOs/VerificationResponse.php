<?php

namespace SkyHacker\LaravelPayments\DTOs;

use DateTimeImmutable;
use SkyHacker\LaravelPayments\Enums\PaymentStatus;
use SkyHacker\LaravelPayments\Support\Money;

readonly class VerificationResponse
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $reference,
        public ?string $providerReference,
        public PaymentStatus $status,
        public Money $money,
        public string $gateway,
        public ?DateTimeImmutable $paidAt = null,
        public array $raw = [],
    ) {
    }

    public function isSuccessful(): bool
    {
        return $this->status === PaymentStatus::SUCCESSFUL;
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

        $paidAt = null;
        $rawPaidAt = $data['paid_at'] ?? null;

        if ($rawPaidAt instanceof DateTimeImmutable) {
            $paidAt = $rawPaidAt;
        } elseif (is_string($rawPaidAt) && $rawPaidAt !== '') {
            $parsed = date_create_immutable($rawPaidAt);
            $paidAt = $parsed !== false ? $parsed : null;
        }

        return new self(
            reference: (string) ($data['reference'] ?? ''),
            providerReference: isset($data['provider_reference']) ? (string) $data['provider_reference'] : null,
            status: $status,
            money: $money,
            gateway: (string) ($data['gateway'] ?? ''),
            paidAt: $paidAt,
            raw: is_array($data['raw'] ?? null) ? $data['raw'] : [],
        );
    }
}