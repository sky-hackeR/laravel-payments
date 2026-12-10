<?php

namespace SkyHacker\LaravelPayments\Gateways;

use SkyHacker\LaravelPayments\Contracts\ContextualVerificationGatewayInterface;
use SkyHacker\LaravelPayments\Exceptions\GatewayException;

class InterswitchGateway extends AbstractGateway implements ContextualVerificationGatewayInterface
{
    public function getName(): string
    {
        return 'interswitch';
    }

    /**
     * Creates an Interswitch Paybill checkout link.
     *
     * The input accepts the package's common keys (`email`, `amount`, `reference`,
     * `currency`, `callback_url`) and optional Interswitch field names. `amount`
     * must be a positive integer in the currency's minor unit (kobo for NGN).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws GatewayException
     */
    public function initialize(array $payload): array
    {
        $email = $payload['customerEmail'] ?? $payload['cust_email'] ?? $payload['email'] ?? null;
        $amount = $payload['amount'] ?? null;
        $reference = $payload['txn_ref'] ?? $payload['reference'] ?? null;
        $redirectUrl = $payload['redirectUrl'] ?? $payload['site_redirect_url'] ?? $payload['callback_url'] ?? null;
        $integerAmount = filter_var($amount, FILTER_VALIDATE_INT);

        if (
            ! is_string($email)
            || $email === ''
            || $integerAmount === false
            || $integerAmount <= 0
            || ! is_string($reference)
            || $reference === ''
            || ! is_string($redirectUrl)
            || $redirectUrl === ''
        ) {
            throw new GatewayException(
                $this->getName(),
                'Interswitch requires customer email, a positive integer amount in minor units, a transaction reference, and a redirect URL.',
            );
        }

        $currency = $payload['currencyCode'] ?? $payload['currency_code'] ?? $payload['currency'] ?? 'NGN';
        $currencyCode = strtoupper((string) $currency) === 'NGN' ? '566' : (string) $currency;
        $request = [
            'merchantCode' => $this->requireConfigValue('merchant_code'),
            'payableCode' => $this->requireConfigValue('pay_item_id'),
            'amount' => (string) $integerAmount,
            'redirectUrl' => $redirectUrl,
            'customerId' => (string) ($payload['customerId'] ?? $payload['customer_id'] ?? $email),
            'currencyCode' => $currencyCode,
            'customerEmail' => $email,
        ];

        $response = $this->http->post(
            gateway: $this->getName(),
            baseUrl: (string) $this->getConfigValue('base_url', 'https://sandbox.interswitchng.com'),
            uri: '/paymentgateway/api/v1/paybill',
            payload: $request,
        )->throwIfFailed($this->getName(), 'Failed to create Interswitch payment link.');

        $this->throwIfProviderRejected(
            in_array((string) data_get($response->body, 'code'), ['200'], true),
            $response->body,
            'Failed to create Interswitch payment link.',
        );

        return $response->body;
    }

    /**
     * Pass the original amount in minor units as `amount` in the verification context.
     * For NGN, an amount of 1500 naira must be passed as 150000 kobo.
     *
     * @param  array<string, mixed>  $context  `amount` is a positive integer in minor units (kobo for NGN).
     * @return array<string, mixed>
     *
     * @throws GatewayException
     */
    public function verify(string $reference): array
    {
        throw new GatewayException(
            $this->getName(),
            'Interswitch verification requires the original amount; use verifyWithContext().',
        );
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     *
     * @throws GatewayException
     */
    public function verifyWithContext(string $reference, array $context): array
    {
        $amount = $context['amount'] ?? null;
        $integerAmount = filter_var($amount, FILTER_VALIDATE_INT);

        if ($integerAmount === false || $integerAmount <= 0) {
            throw new GatewayException(
                $this->getName(),
                'Interswitch verification requires the original positive integer amount in minor units in the context.',
            );
        }

        return $this->http->get(
            gateway: $this->getName(),
            baseUrl: (string) $this->getConfigValue('base_url', 'https://sandbox.interswitchng.com'),
            uri: '/collections/api/v1/gettransaction',
            query: [
                'merchantcode' => $this->requireConfigValue('merchant_code'),
                'transactionreference' => $reference,
                'amount' => $integerAmount,
            ],
        )->throwIfFailed($this->getName(), 'Failed to verify Interswitch transaction.')->body;
    }
}
