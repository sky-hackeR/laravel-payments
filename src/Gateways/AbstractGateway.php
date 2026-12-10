<?php

namespace SkyHacker\LaravelPayments\Gateways;

use SkyHacker\LaravelPayments\Contracts\PaymentGatewayInterface;
use SkyHacker\LaravelPayments\Enums\PaymentStatus;
use SkyHacker\LaravelPayments\Exceptions\GatewayException;
use SkyHacker\LaravelPayments\Http\HttpClientFactory;

abstract class AbstractGateway implements PaymentGatewayInterface
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        protected readonly array $config,
        protected readonly HttpClientFactory $http,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    protected function config(): array
    {
        return $this->config;
    }

    protected function getConfigValue(string $key, mixed $default = null): mixed
    {
        return data_get($this->config, $key, $default);
    }

    protected function requireConfigValue(string $key): string
    {
        $value = $this->getConfigValue($key);

        if (! is_string($value) || trim($value) === '') {
            throw new GatewayException(
                $this->getName(),
                sprintf('The [%s] configuration value is required.', $key),
            );
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $body
     */
    protected function throwIfProviderRejected(bool $successful, array $body, string $defaultMessage): void
    {
        if ($successful) {
            return;
        }

        $message = data_get($body, 'message')
            ?? data_get($body, 'responseMessage')
            ?? $defaultMessage;

        throw new GatewayException(
            $this->getName(),
            is_string($message) && trim($message) !== '' ? $message : $defaultMessage,
        );
    }

    protected function normalizeStatus(?string $status): PaymentStatus
    {
        $normalized = strtolower(trim((string) $status));

        return match ($normalized) {
            'success', 'successful', 'paid', 'completed', 'settled' => PaymentStatus::SUCCESSFUL,
            'pending', 'awaiting_payment', 'initialized' => PaymentStatus::PENDING,
            'processing', 'in_progress' => PaymentStatus::PROCESSING,
            'failed', 'declined', 'error' => PaymentStatus::FAILED,
            'cancelled', 'canceled', 'voided' => PaymentStatus::CANCELLED,
            'abandoned', 'expired' => PaymentStatus::ABANDONED,
            'reversed', 'refunded' => PaymentStatus::REVERSED,
            default => PaymentStatus::UNKNOWN,
        };
    }
}