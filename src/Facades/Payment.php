<?php

namespace SkyHacker\LaravelPayments\Facades;

use Closure;
use Illuminate\Support\Facades\Facade;
use SkyHacker\LaravelPayments\Contracts\PaymentGatewayInterface;
use SkyHacker\LaravelPayments\DTOs\PaymentRequest;
use SkyHacker\LaravelPayments\DTOs\PaymentResponse;
use SkyHacker\LaravelPayments\DTOs\VerificationRequest;
use SkyHacker\LaravelPayments\DTOs\VerificationResponse;
use SkyHacker\LaravelPayments\Managers\PaymentManager;

/**
 * @method static string getDefaultDriver()
 * @method static PaymentGatewayInterface driver(?string $driver = null)
 * @method static PaymentGatewayInterface gateway(?string $name = null)
 * @method static PaymentResponse initialize(PaymentRequest $request, ?string $gateway = null)
 * @method static VerificationResponse verify(VerificationRequest $request, ?string $gateway = null)
 * @method static PaymentManager registerGateway(string $name, string|Closure $driver)
 * @method static array<string, mixed> gatewayConfig(string $name)
 * @method static bool hasGateway(string $name)
 * @method static array<int, string> registeredGateways()
 * @method static PaymentManager extend(string $driver, Closure $callback)
 *
 * @see PaymentManager
 */
class Payment extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PaymentManager::class;
    }
}
