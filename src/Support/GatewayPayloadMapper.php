<?php

namespace SkyHacker\LaravelPayments\Support;

use SkyHacker\LaravelPayments\DTOs\PaymentRequest;
use SkyHacker\LaravelPayments\DTOs\PaymentResponse;
use SkyHacker\LaravelPayments\DTOs\VerificationRequest;
use SkyHacker\LaravelPayments\DTOs\VerificationResponse;
use SkyHacker\LaravelPayments\Enums\PaymentStatus;
use SkyHacker\LaravelPayments\Exceptions\GatewayException;

class GatewayPayloadMapper
{
    /**
     * @return array<string, mixed>
     */
    public static function toProviderPayload(string $gateway, PaymentRequest $request): array
    {
        $payload = match ($gateway) {
            'paystack' => [
                'email' => $request->email,
                'amount' => $request->money->minorAmount,
                'currency' => $request->money->currency,
                'reference' => $request->reference,
                'callback_url' => $request->callbackUrl,
                'metadata' => $request->metadata,
            ],
            'flutterwave' => array_filter([
                'tx_ref' => $request->reference,
                'amount' => $request->money->toMajorString(),
                'currency' => $request->money->currency,
                'redirect_url' => $request->callbackUrl,
                'customer' => array_filter([
                    'email' => $request->email,
                    'name' => $request->customerName,
                    'phonenumber' => $request->phone,
                ], static fn (mixed $value): bool => $value !== null),
                'meta' => $request->metadata,
            ], static fn (mixed $value): bool => $value !== null),
            'stripe' => self::stripePayload($request),
            'monnify' => self::monnifyPayload($request),
            'interswitch' => [
                'email' => $request->email,
                'amount' => $request->money->minorAmount,
                'currency' => $request->money->currency,
                'reference' => $request->reference,
                'callback_url' => $request->callbackUrl,
                'customerName' => $request->customerName,
                'customerId' => $request->email,
            ],
            default => $request->toArray(),
        };

        return array_replace($payload, $request->options);
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function paymentResponse(string $gateway, PaymentRequest $request, array $raw): PaymentResponse
    {
        $providerReference = match ($gateway) {
            'paystack' => self::stringValue(data_get($raw, 'data.id')),
            'flutterwave' => self::stringValue(data_get($raw, 'data.id')),
            'stripe' => self::stringValue(data_get($raw, 'id')),
            'monnify' => self::stringValue(data_get($raw, 'responseBody.transactionReference')),
            'interswitch' => self::stringValue(
                data_get($raw, 'reference') ?? data_get($raw, 'transactionReference')
            ),
            default => self::stringValue($raw['provider_reference'] ?? null),
        };

        $authorizationUrl = match ($gateway) {
            'paystack' => data_get($raw, 'data.authorization_url'),
            'flutterwave' => data_get($raw, 'data.link'),
            'stripe' => data_get($raw, 'url'),
            'monnify' => data_get($raw, 'responseBody.checkoutUrl'),
            'interswitch' => data_get($raw, 'paymentUrl'),
            default => $raw['authorization_url'] ?? null,
        };

        return new PaymentResponse(
            reference: $request->reference,
            providerReference: $providerReference,
            authorizationUrl: is_string($authorizationUrl) ? $authorizationUrl : null,
            status: PaymentStatus::PENDING,
            money: $request->money,
            gateway: $gateway,
            raw: $raw,
        );
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function verificationResponse(
        string $gateway,
        VerificationRequest $request,
        array $raw,
    ): VerificationResponse {
        if ($gateway === 'flutterwave') {
            self::validateFlutterwaveVerification($request, $raw);
        }

        $providerStatus = match ($gateway) {
            'paystack', 'flutterwave' => data_get($raw, 'data.status'),
            'stripe' => strtolower((string) data_get($raw, 'status')) === 'expired'
                ? 'expired'
                : data_get($raw, 'payment_status'),
            'monnify' => data_get($raw, 'responseBody.paymentStatus'),
            'interswitch' => data_get($raw, 'ResponseCode') === null
                ? null
                : ((string) data_get($raw, 'ResponseCode') === '00' ? 'successful' : 'failed'),
            default => $raw['status'] ?? null,
        };

        $status = self::normalizeStatus(is_string($providerStatus) ? $providerStatus : null);
        $amount = self::verifiedMoney($gateway, $raw, $request->money);
        $providerReference = match ($gateway) {
            'paystack' => self::stringValue(data_get($raw, 'data.id')),
            'flutterwave' => self::stringValue(data_get($raw, 'data.id')),
            'stripe' => self::stringValue(data_get($raw, 'id')),
            'monnify' => self::stringValue(data_get($raw, 'responseBody.transactionReference')),
            'interswitch' => self::stringValue(
                data_get($raw, 'transactionreference') ?? data_get($raw, 'TransactionReference')
            ),
            default => self::stringValue($raw['provider_reference'] ?? null),
        };

        return new VerificationResponse(
            reference: $request->reference,
            providerReference: $providerReference ?? $request->providerReference,
            status: $status,
            money: $amount,
            gateway: $gateway,
            paidAt: null,
            raw: $raw,
        );
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    private static function validateFlutterwaveVerification(VerificationRequest $request, array $raw): void
    {
        $transactionId = self::stringValue(data_get($raw, 'data.id'));

        if (
            $transactionId === null
            || ! ctype_digit($transactionId)
            || ($request->providerReference !== null && $transactionId !== $request->providerReference)
        ) {
            throw new GatewayException(
                'flutterwave',
                'Flutterwave verification returned a missing or unexpected transaction ID.',
            );
        }

        if (data_get($raw, 'data.tx_ref') !== $request->reference) {
            throw new GatewayException(
                'flutterwave',
                'Flutterwave verification returned a transaction for a different payment reference.',
            );
        }

        $currency = data_get($raw, 'data.currency');

        if (! is_string($currency) || strtoupper($currency) !== $request->money->currency) {
            throw new GatewayException(
                'flutterwave',
                'Flutterwave verification returned a different or missing currency.',
            );
        }

        $amount = data_get($raw, 'data.amount');

        if (! is_int($amount) && ! is_float($amount) && ! is_string($amount)) {
            throw new GatewayException(
                'flutterwave',
                'Flutterwave verification response did not contain a valid transaction amount.',
            );
        }

        try {
            $verifiedMoney = Money::fromMajor($amount, $currency);
        } catch (\InvalidArgumentException $exception) {
            throw new GatewayException(
                'flutterwave',
                'Flutterwave verification response contained an invalid transaction amount.',
                previous: $exception,
            );
        }

        if (! $verifiedMoney->equals($request->money)) {
            throw new GatewayException(
                'flutterwave',
                'Flutterwave verification returned a different transaction amount.',
            );
        }
    }

    private static function stripePayload(PaymentRequest $request): array
    {
        if (! is_string($request->callbackUrl) || trim($request->callbackUrl) === '') {
            throw new GatewayException('stripe', 'A callback URL is required to create a Stripe Checkout Session.');
        }

        return [
            'mode' => 'payment',
            'success_url' => $request->callbackUrl,
            'cancel_url' => $request->cancelUrl ?? $request->callbackUrl,
            'client_reference_id' => $request->reference,
            'customer_email' => $request->email,
            'line_items' => [[
                'price_data' => [
                    'currency' => strtolower($request->money->currency),
                    'unit_amount' => $request->money->minorAmount,
                    'product_data' => [
                        'name' => $request->description ?? 'Payment',
                    ],
                ],
                'quantity' => 1,
            ]],
            'metadata' => $request->metadata,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function monnifyPayload(PaymentRequest $request): array
    {
        if (! is_string($request->customerName) || trim($request->customerName) === '') {
            throw new GatewayException('monnify', 'A customer name is required to initialize a Monnify transaction.');
        }

        return array_filter([
            'amount' => $request->money->toMajorString(),
            'customerName' => $request->customerName,
            'customerEmail' => $request->email,
            'paymentReference' => $request->reference,
            'paymentDescription' => $request->description ?? 'Payment',
            'currencyCode' => $request->money->currency,
            'redirectUrl' => $request->callbackUrl,
            'paymentMethod' => $request->options['paymentMethod'] ?? null,
            'metaData' => $request->metadata ?: null,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    private static function verifiedMoney(string $gateway, array $raw, Money $fallback): Money
    {
        $amount = match ($gateway) {
            'paystack' => data_get($raw, 'data.amount'),
            'flutterwave' => data_get($raw, 'data.amount'),
            'stripe' => data_get($raw, 'amount_total'),
            'monnify' => data_get($raw, 'responseBody.amountPaid')
                ?? data_get($raw, 'responseBody.totalPayable'),
            'interswitch' => data_get($raw, 'Amount'),
            default => $raw['amount'] ?? null,
        };

        if (! is_int($amount) && ! is_float($amount) && ! is_string($amount)) {
            return $fallback;
        }

        try {
            return match ($gateway) {
                'flutterwave', 'monnify' => Money::fromMajor($amount, $fallback->currency),
                default => Money::fromMinor((int) $amount, $fallback->currency),
            };
        } catch (\InvalidArgumentException) {
            return $fallback;
        }
    }

    private static function normalizeStatus(?string $status): PaymentStatus
    {
        return match (strtolower(trim((string) $status))) {
            'success', 'successful', 'paid', 'completed', 'settled', 'no_payment_required' => PaymentStatus::SUCCESSFUL,
            'pending', 'awaiting_payment', 'initialized', 'open', 'unpaid' => PaymentStatus::PENDING,
            'processing', 'in_progress' => PaymentStatus::PROCESSING,
            'failed', 'declined', 'error' => PaymentStatus::FAILED,
            'cancelled', 'canceled', 'voided' => PaymentStatus::CANCELLED,
            'abandoned', 'expired' => PaymentStatus::ABANDONED,
            'reversed', 'refunded' => PaymentStatus::REVERSED,
            default => PaymentStatus::UNKNOWN,
        };
    }

    private static function stringValue(mixed $value): ?string
    {
        return is_string($value) || is_int($value) ? (string) $value : null;
    }
}
