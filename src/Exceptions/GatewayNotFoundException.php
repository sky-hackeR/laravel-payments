<?php

namespace SkyHacker\LaravelPayments\Exceptions;

use Throwable;

class GatewayNotFoundException extends PaymentException
{
    public function __construct(
        public readonly string $gateway,
        string $message = '',
        int $code = 0,
        ?Throwable $previous = null
    ) {
        $resolvedMessage = $message !== ''
            ? $message
            : sprintf('Payment gateway driver [%s] is not registered or configured.', $gateway);

        parent::__construct($resolvedMessage, $code, $previous);
    }
}