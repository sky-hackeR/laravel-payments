<?php

use App\Http\Controllers\PaymentWebhookController;
use App\Payments\Gateways\FlutterwaveGateway;
use Illuminate\Support\Facades\Artisan;
use SkyHacker\LaravelPayments\Facades\Payment;

it('rejects a gateway class name without a driver identifier', function (): void {
    expect(Artisan::call('make:payment-gateway', ['name' => 'Gateway']))->toBe(1);
});

it('generates a custom gateway class from the package stub', function (): void {
    $originalBasePath = $this->app->basePath();
    $basePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'laravel-payments-'.bin2hex(random_bytes(6));
    $path = $basePath.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'Payments'
        .DIRECTORY_SEPARATOR.'Gateways'.DIRECTORY_SEPARATOR.'FlutterwaveGateway.php';

    $this->app->setBasePath($basePath);

    try {
        expect(Artisan::call('make:payment-gateway', ['name' => 'FlutterwaveGateway']))->toBe(0);

        $contents = file_get_contents($path);
        $output = Artisan::output();

        expect($contents)->toContain('class FlutterwaveGateway extends AbstractGateway')
            ->and($contents)->toContain("return 'flutterwave';")
            ->and($contents)->toContain('Implement payment initialization')
            ->and($output)->toContain('config/payments.php');

        require_once $path;

        expect(class_exists(FlutterwaveGateway::class))->toBeTrue();

        Payment::registerGateway('flutterwave', FlutterwaveGateway::class);

        expect(Payment::gateway('flutterwave')->getName())->toBe('flutterwave');
        expect(Artisan::call('make:payment-gateway', ['name' => 'FlutterwaveGateway']))->toBe(1);
    } finally {
        if (is_file($path)) {
            unlink($path);
        }

        @rmdir(dirname($path));
        @rmdir(dirname(dirname($path)));
        @rmdir(dirname(dirname(dirname($path))));
        @rmdir(dirname(dirname(dirname(dirname($path)))));
        @rmdir($basePath);
        $this->app->setBasePath($originalBasePath);
    }
});

it('generates a webhook controller that fails closed until implemented', function (): void {
    $originalBasePath = $this->app->basePath();
    $basePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'laravel-payments-'.bin2hex(random_bytes(6));
    $path = $basePath.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'Http'
        .DIRECTORY_SEPARATOR.'Controllers'.DIRECTORY_SEPARATOR.'PaymentWebhookController.php';

    $this->app->setBasePath($basePath);

    try {
        expect(Artisan::call('payments:install-webhook'))->toBe(0);

        $contents = file_get_contents($path);

        expect($contents)->toContain('class PaymentWebhookController')
            ->and($contents)->toContain("'Webhook handling is not implemented.'")
            ->and($contents)->toContain('], 501)');

        require_once $path;

        expect(class_exists(PaymentWebhookController::class))->toBeTrue();
        expect(Artisan::call('payments:install-webhook'))->toBe(1);
    } finally {
        if (is_file($path)) {
            unlink($path);
        }

        @rmdir(dirname($path));
        @rmdir(dirname(dirname($path)));
        @rmdir(dirname(dirname(dirname($path))));
        @rmdir(dirname(dirname(dirname(dirname($path)))));
        @rmdir($basePath);
        $this->app->setBasePath($originalBasePath);
    }
});
