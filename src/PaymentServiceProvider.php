<?php

namespace SkyHacker\LaravelPayments;

use Illuminate\Contracts\Container\Container;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use SkyHacker\LaravelPayments\Commands\InstallWebhookCommand;
use SkyHacker\LaravelPayments\Commands\MakePaymentGatewayCommand;
use SkyHacker\LaravelPayments\Commands\PaymentStatusCommand;
use SkyHacker\LaravelPayments\Contracts\PaymentGatewayInterface;
use SkyHacker\LaravelPayments\Gateways\FlutterwaveGateway;
use SkyHacker\LaravelPayments\Gateways\InterswitchGateway;
use SkyHacker\LaravelPayments\Gateways\MonnifyGateway;
use SkyHacker\LaravelPayments\Gateways\PaystackGateway;
use SkyHacker\LaravelPayments\Gateways\StripeGateway;
use SkyHacker\LaravelPayments\Managers\PaymentManager;

class PaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/payments.php',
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
                __DIR__.'/../config/payments.php' => config_path('payments.php'),
            ], 'payments-config');

            $this->commands([
                MakePaymentGatewayCommand::class,
                InstallWebhookCommand::class,
                PaymentStatusCommand::class,
            ]);
        }

        $builtInGateways = [
            'paystack' => PaystackGateway::class,
            'flutterwave' => FlutterwaveGateway::class,
            'stripe' => StripeGateway::class,
            'monnify' => MonnifyGateway::class,
            'interswitch' => InterswitchGateway::class,
        ];

        $manager = $this->app->make(PaymentManager::class);

        foreach ($builtInGateways as $name => $gateway) {
            if (filter_var(config("payments.gateways.{$name}.enabled"), FILTER_VALIDATE_BOOLEAN)) {
                $manager->registerGateway($name, $gateway);
            }
        }

        foreach (config('payments.gateways', []) as $name => $gatewayConfig) {
            if (
                isset($builtInGateways[$name])
                || ! is_array($gatewayConfig)
                || ! filter_var($gatewayConfig['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)
            ) {
                continue;
            }

            $driver = $gatewayConfig['driver'] ?? null;

            if (! is_string($driver) || ! is_a($driver, PaymentGatewayInterface::class, true)) {
                throw new InvalidArgumentException(sprintf(
                    'Enabled custom payment gateway [%s] must configure a class implementing [%s] as its [driver].',
                    $name,
                    PaymentGatewayInterface::class,
                ));
            }

            $manager->registerGateway((string) $name, $driver);
        }
    }
}
