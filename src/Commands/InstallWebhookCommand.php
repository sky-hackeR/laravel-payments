<?php

namespace SkyHacker\LaravelPayments\Commands;

use Illuminate\Console\Command;

class InstallWebhookCommand extends Command
{
    protected $signature = 'payments:install-webhook
        {--force : Overwrite the webhook controller if it already exists}';

    protected $description = 'Generate an application webhook controller starter';

    public function handle(): int
    {
        $directory = $this->laravel->basePath('app/Http/Controllers');
        $path = $directory . DIRECTORY_SEPARATOR . 'PaymentWebhookController.php';

        if (is_file($path) && ! $this->option('force')) {
            $this->error(sprintf('Webhook controller already exists: %s', $path));

            return self::FAILURE;
        }

        $stubPath = dirname(__DIR__, 2) . '/stubs/webhook-controller.stub';

        if (! is_file($stubPath)) {
            $this->error(sprintf('Webhook controller stub does not exist: %s', $stubPath));

            return self::FAILURE;
        }

        $contents = file_get_contents($stubPath);

        if ($contents === false) {
            $this->error(sprintf('Unable to read webhook controller stub: %s', $stubPath));

            return self::FAILURE;
        }

        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            $this->error(sprintf('Unable to create controller directory: %s', $directory));

            return self::FAILURE;
        }

        if (file_put_contents($path, $contents, LOCK_EX) === false) {
            $this->error(sprintf('Unable to write webhook controller: %s', $path));

            return self::FAILURE;
        }

        $this->info(sprintf('Created webhook controller: %s', $path));
        $this->line('Add a route to the controller and implement provider signature verification before processing events.');

        return self::SUCCESS;
    }
}
