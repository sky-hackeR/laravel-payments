<?php

namespace SkyHacker\LaravelPayments\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

class MakePaymentGatewayCommand extends Command
{
    protected $signature = 'make:payment-gateway
        {name : The gateway class name}
        {--force : Overwrite the gateway class if it already exists}';

    protected $description = 'Generate an application payment gateway driver';

    public function handle(): int
    {
        $name = (string) $this->argument('name');

        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
            $this->error('The gateway name must be a valid PHP class name.');

            return self::FAILURE;
        }

        $class = Str::studly($name);
        $gateway = Str::snake((string) preg_replace('/Gateway$/i', '', $class));

        if ($gateway === '') {
            $this->error('The gateway class name must include a gateway identifier before the Gateway suffix.');

            return self::FAILURE;
        }

        $directory = $this->laravel->basePath('app/Payments/Gateways');
        $path = $directory.DIRECTORY_SEPARATOR.$class.'.php';

        if (is_file($path) && ! $this->option('force')) {
            $this->error(sprintf('Gateway class already exists: %s', $path));

            return self::FAILURE;
        }

        $stubPath = dirname(__DIR__, 2).'/stubs/gateway.stub';

        if (! is_file($stubPath)) {
            $this->error(sprintf('Gateway stub does not exist: %s', $stubPath));

            return self::FAILURE;
        }

        $contents = file_get_contents($stubPath);

        if ($contents === false) {
            $this->error(sprintf('Unable to read gateway stub: %s', $stubPath));

            return self::FAILURE;
        }

        $contents = str_replace(
            ['{{ class }}', '{{ gateway }}'],
            [$class, $gateway],
            $contents,
        );

        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            $this->error(sprintf('Unable to create gateway directory: %s', $directory));

            return self::FAILURE;
        }

        if (file_put_contents($path, $contents, LOCK_EX) === false) {
            $this->error(sprintf('Unable to write gateway class: %s', $path));

            return self::FAILURE;
        }

        $this->info(sprintf('Created gateway class: %s', $path));
        $this->line(sprintf(
            'To auto-register it, add an enabled [%s] entry with driver [\\App\\Payments\\Gateways\\%s::class] to config/payments.php.',
            $gateway,
            $class,
        ));

        return self::SUCCESS;
    }
}
