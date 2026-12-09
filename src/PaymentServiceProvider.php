<?php

namespace SkyHacker\LaravelPayments;

use Illuminate\Contracts\Container\Container;
use Illuminate\Support\ServiceProvider;
use SkyHacker\LaravelPayments\Contracts\PaymentGatewayInterface;
use SkyHacker\LaravelPayments\Managers\PaymentManager;

class PaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/payments.php',
            'payments'
        );

        $this->app->singleton(PaymentManager::class, function (Container $app): PaymentManager {
            return new PaymentManager($app);
        });

        $this->app->alias(PaymentManager::class, 'payments');

        $this->app->bind(PaymentGatewayInterface::class, function (Container $app): PaymentGatewayInterface {
            return $app->make(PaymentManager::class)->gateway();
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/payments.php' => config_path('payments.php'),
            ], 'payments-config');
        }
    }
}