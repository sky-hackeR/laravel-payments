<?php

namespace SkyHacker\LaravelPayments\Managers;

use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Manager;
use InvalidArgumentException;
use SkyHacker\LaravelPayments\Contracts\ContextualVerificationGatewayInterface;
use SkyHacker\LaravelPayments\Contracts\PaymentGatewayInterface;
use SkyHacker\LaravelPayments\DTOs\PaymentRequest;
use SkyHacker\LaravelPayments\DTOs\PaymentResponse;
use SkyHacker\LaravelPayments\DTOs\VerificationRequest;
use SkyHacker\LaravelPayments\DTOs\VerificationResponse;
use SkyHacker\LaravelPayments\Exceptions\GatewayNotFoundException;
use SkyHacker\LaravelPayments\Http\HttpClientFactory;
use SkyHacker\LaravelPayments\Support\GatewayPayloadMapper;

class PaymentManager extends Manager
{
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

    public function initialize(PaymentRequest $request, ?string $gateway = null): PaymentResponse
    {
        $driver = $this->gateway($gateway);
        $name = $driver->getName();
        $raw = $driver->initialize(GatewayPayloadMapper::toProviderPayload($name, $request));

        return GatewayPayloadMapper::paymentResponse($name, $request, $raw);
    }

    public function verify(VerificationRequest $request, ?string $gateway = null): VerificationResponse
    {
        $driver = $this->gateway($gateway);
        $name = $driver->getName();

        if ($driver instanceof ContextualVerificationGatewayInterface) {
            $raw = $driver->verifyWithContext($request->reference, [
                'amount' => $request->money->minorAmount,
            ]);
        } else {
            $reference = $name === 'paystack'
                ? $request->reference
                : ($request->providerReference ?? $request->reference);
            $raw = $driver->verify($reference);
        }

        return GatewayPayloadMapper::verificationResponse($name, $request, $raw);
    }

    /**
     * Register a custom gateway class or factory closure without editing core files.
     *
     * @param  class-string<PaymentGatewayInterface>|Closure  $driver
     */
    public function registerGateway(string $name, string|Closure $driver): static
    {
        return $this->extend($name, function (Container $app) use ($name, $driver): PaymentGatewayInterface {
            $config = $this->gatewayConfig($name);
            $instance = is_string($driver)
                ? $app->make($driver, [
                    'config' => $config,
                    'http' => $app->make(HttpClientFactory::class),
                ])
                : $driver($app, $config);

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
            if (! isset($this->customCreators[$name])) {
                throw new GatewayNotFoundException($name);
            }

            return [];
        }

        return $config;
    }

    public function hasGateway(string $name): bool
    {
        return isset($this->customCreators[$name]);
    }

    /**
     * @return array<int, string>
     */
    public function registeredGateways(): array
    {
        return array_keys($this->customCreators);
    }

    /**
     * @param  string  $driver
     */
    protected function createDriver($driver): PaymentGatewayInterface
    {
        if (isset($this->customCreators[$driver])) {
            return $this->callCustomCreator($driver);
        }

        throw new GatewayNotFoundException($driver);
    }
}
