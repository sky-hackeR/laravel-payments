<?php

namespace SkyHacker\LaravelPayments\Commands;

use Illuminate\Console\Command;
use SkyHacker\LaravelPayments\Managers\PaymentManager;

class PaymentStatusCommand extends Command
{
    protected $signature = 'payments:status';

    protected $description = 'Show which configured payment gateways are enabled and registered';

    public function handle(PaymentManager $manager): int
    {
        $gatewayConfig = config('payments.gateways', []);
        $registered = $manager->registeredGateways();
        $names = array_values(array_unique(array_merge(
            is_array($gatewayConfig) ? array_keys($gatewayConfig) : [],
            $registered,
        )));
        $rows = [];
        $registrationError = false;

        foreach ($names as $name) {
            $config = is_array($gatewayConfig) ? ($gatewayConfig[$name] ?? null) : null;
            $enabled = is_array($config) && array_key_exists('enabled', $config)
                ? filter_var($config['enabled'], FILTER_VALIDATE_BOOLEAN)
                : null;
            $isRegistered = $manager->hasGateway((string) $name);

            if ($enabled === true && ! $isRegistered) {
                $registrationError = true;
            }

            $rows[] = [
                $name,
                $enabled === null ? 'not configured' : ($enabled ? 'yes' : 'no'),
                $isRegistered ? 'yes' : 'no',
            ];
        }

        if ($rows === []) {
            $this->warn('No payment gateways are configured or registered.');

            return self::SUCCESS;
        }

        $this->table(['Gateway', 'Enabled', 'Registered'], $rows);

        if ($registrationError) {
            $this->error('One or more enabled gateways could not be registered. Check their configuration.');

            return self::FAILURE;
        }

        $this->info('Enabled built-in and configured custom gateways are registered automatically.');

        return self::SUCCESS;
    }
}
