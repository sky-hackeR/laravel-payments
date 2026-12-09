<?php

namespace SkyHacker\LaravelPayments\Facades;

use Closure;
use Illuminate\Support\Facades\Facade;
use SkyHacker\LaravelPayments\Contracts\PaymentGatewayInterface;
use SkyHacker\LaravelPayments\Managers\PaymentManager;

/**
 * @method static string getDefaultDriver()
 * @method static PaymentGatewayInterface driver(?string $driver = null)
 * @method static PaymentGatewayInterface gateway(?string $name = null)
 * @method static PaymentManager registerGateway(string $name, string|Closure $driver)
 * @method static array<string, mixed> gatewayConfig(string $name)
 * @method static bool hasGateway(string $name)
 * @method static array<int, string> registeredGateways()
 * @method static PaymentManager extend(string $driver, Closure $callback)
 *
 * @see \SkyHacker\LaravelPayments\Managers\PaymentManager
 */
class Payment extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PaymentManager::class;
    }
}