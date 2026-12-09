<?php

namespace SkyHacker\LaravelPayments\Managers;

use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Manager;
use InvalidArgumentException;
use SkyHacker\LaravelPayments\Contracts\PaymentGatewayInterface;
use SkyHacker\LaravelPayments\Exceptions\GatewayNotFoundException;

class PaymentManager extends Manager
{
    /**
     * @var array<string, class-string<PaymentGatewayInterface>|Closure>
     */
    protected array $gatewayCreators = [];

    public function __construct(Container $container)
    {
        parent::__construct($container);
    }

    public function getDefaultDriver(): string
    {
        $default = $this->config->get('payments.default');

        if (! is_string($default) || $default === '') {
            throw new GatewayNotFoundException('default', 'No default payment gateway is configured.');
        }

        return $default;
    }

    public function gateway(?string $name = null): PaymentGatewayInterface
    {
        return $this->driver($name);
    }

    /**
     * Register a custom gateway class or factory closure without editing core files.
     *
     * @param  class-string<PaymentGatewayInterface>|Closure  $driver
     */
    public function registerGateway(string $name, string|Closure $driver): static
    {
        $this->gatewayCreators[$name] = $driver;

        if (is_string($driver)) {
            return $this->extend($name, function (Container $app) use ($name, $driver): PaymentGatewayInterface {
                $config = $this->gatewayConfig($name);
                $instance = $app->make($driver, ['config' => $config]);

                if (! $instance instanceof PaymentGatewayInterface) {
                    throw new InvalidArgumentException(
                        sprintf('Gateway [%s] must implement [%s].', $name, PaymentGatewayInterface::class)
                    );
                }

                return $instance;
            });
        }

        return $this->extend($name, function (Container $app) use ($name, $driver): PaymentGatewayInterface {
            $config = $this->gatewayConfig($name);
            $instance = $driver($app, $config);

            if (! $instance instanceof PaymentGatewayInterface) {
                throw new InvalidArgumentException(
                    sprintf('Gateway [%s] must implement [%s].', $name, PaymentGatewayInterface::class)
                );
            }

            return $instance;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function gatewayConfig(string $name): array
    {
        $config = $this->config->get("payments.gateways.{$name}");

        if (! is_array($config)) {
            if (! isset($this->gatewayCreators[$name]) && ! isset($this->customCreators[$name])) {
                throw new GatewayNotFoundException($name);
            }

            return [];
        }

        return $config;
    }

    public function hasGateway(string $name): bool
    {
        return isset($this->customCreators[$name])
            || isset($this->gatewayCreators[$name])
            || is_array($this->config->get("payments.gateways.{$name}"));
    }

    /**
     * @return array<int, string>
     */
    public function registeredGateways(): array
    {
        $configured = array_keys((array) $this->config->get('payments.gateways', []));
        $custom = array_keys($this->customCreators);
        $registered = array_keys($this->gatewayCreators);

        return array_values(array_unique(array_merge($configured, $custom, $registered)));
    }

    /**
     * @param  string  $driver
     */
    protected function createDriver($driver): PaymentGatewayInterface
    {
        if (isset($this->customCreators[$driver])) {
            return $this->callCustomCreator($driver);
        }

        $method = 'create' . str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $driver))) . 'Driver';

        if (method_exists($this, $method)) {
            return $this->{$method}();
        }

        throw new GatewayNotFoundException($driver);
    }
}