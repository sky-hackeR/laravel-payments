<?php

namespace SkyHacker\LaravelPayments\Exceptions;

use Exception;
use Throwable;

class PaymentException extends Exception
{
    public function __construct(
        string $message = 'A payment error occurred.',
        int $code = 0,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}