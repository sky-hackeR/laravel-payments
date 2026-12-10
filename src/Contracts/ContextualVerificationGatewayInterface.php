<?php

namespace SkyHacker\LaravelPayments\Contracts;

interface ContextualVerificationGatewayInterface extends PaymentGatewayInterface
{
    /**
     * `amount` must be the positive integer minor-unit amount used to initialize the payment.
     * For Interswitch NGN transactions, that unit is kobo, not naira.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function verifyWithContext(string $reference, array $context): array;
}
