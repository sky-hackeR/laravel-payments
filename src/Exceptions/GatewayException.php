<?php

namespace SkyHacker\LaravelPayments\Exceptions;

use Throwable;

class GatewayException extends PaymentException
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        public readonly string $gateway,
        string $message,
        int $code = 0,
        public readonly array $context = [],
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}