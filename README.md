git# Laravel Payments (`skyhacker/laravel-payments`)

A driver-based payment processing package for Laravel built with minor-unit money handling, normalized payment statuses, typed DTOs, and a consistent HTTP client wrapper.

## Requirements

- PHP `^8.2`
- Laravel `^11.0 | ^12.0 | ^13.0`

## Installation

Install the package via Composer:

```bash
composer require skyhacker/laravel-payments
```

### Local Development with a Laravel App (e.g., Herd)

To test the package locally inside a Laravel app (such as a plain Laravel app created in Herd with no starter kit):

1. Add a `path` repository pointing to the package directory in your app's `composer.json`:

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "../laravel-payments",
            "options": {
                "symlink": true
            }
        }
    ],
    "require": {
        "skyhacker/laravel-payments": "@dev"
    }
}
```

2. Update dependencies and publish the configuration file:

```bash
composer update skyhacker/laravel-payments
php artisan vendor:publish --tag=payments-config
```

## Configuration

Publish `config/payments.php` using:

```bash
php artisan vendor:publish --tag=payments-config
```

Key configuration options include:

- `default`: Default payment gateway driver (defaults to `PAYMENT_GATEWAY` or `'paystack'`).
- `currency`: Default ISO 4217 currency code (defaults to `PAYMENT_CURRENCY` or `'NGN'`).
- `gateways`: Driver credentials, base URLs, and webhook secrets (`paystack`, `flutterwave`, `stripe`, `monnify`, `interswitch`).
- `http`: Connection (`connect_timeout`) and request (`timeout`) settings in seconds.
- `webhooks`: Webhook route enablement, prefix, and middleware.

## Core Concepts & Usage

### Money & Minor Units (`SkyHacker\LaravelPayments\Support\Money`)

`Money` stores integer minor units (`$minorAmount`) alongside a normalized 3-letter ISO currency code (`$currency`) to avoid floating-point precision issues and handle currencies with different decimal scales (such as 0-decimal `JPY`, 2-decimal `NGN`/`USD`, and 3-decimal `BHD`).

```php
use SkyHacker\LaravelPayments\Support\Money;

$ngn = Money::fromMajor(15000, 'NGN'); // 1500000 kobo
$ngn->toMajorString(); // '15000.00'

$jpy = Money::fromMajor(500, 'JPY'); // 500 minor units (0 decimals)
$bhd = Money::fromMajor('12.345', 'BHD'); // 12345 minor units (3 decimals)
```

### Payment Statuses (`SkyHacker\LaravelPayments\Enums\PaymentStatus`)

`PaymentStatus` provides normalized status cases across gateways:

- `PaymentStatus::PENDING`
- `PaymentStatus::PROCESSING`
- `PaymentStatus::SUCCESSFUL`
- `PaymentStatus::FAILED`
- `PaymentStatus::CANCELLED`
- `PaymentStatus::ABANDONED`
- `PaymentStatus::REVERSED`
- `PaymentStatus::UNKNOWN`

### Request & Response DTOs (`SkyHacker\LaravelPayments\DTOs`)

Build payment requests fluently with `PaymentRequest::make()` and normalize responses with `PaymentResponse` and `VerificationResponse`:

```php
use SkyHacker\LaravelPayments\DTOs\PaymentRequest;
use SkyHacker\LaravelPayments\DTOs\PaymentResponse;
use SkyHacker\LaravelPayments\DTOs\VerificationResponse;

$request = PaymentRequest::make()
    ->email('customer@example.com')
    ->amount(15000, 'NGN')
    ->reference('ORDER-001')
    ->callbackUrl('https://example.com/payments/callback')
    ->customerName('Ada Lovelace')
    ->metadata(['order_id' => 101])
    ->build();

$initResponse = PaymentResponse::fromArray([
    'reference' => 'ORDER-001',
    'provider_reference' => 'ps_ref_123',
    'authorization_url' => 'https://checkout.paystack.com/xyz',
    'status' => 'pending',
    'amount' => 1500000,
    'currency' => 'NGN',
    'gateway' => 'paystack',
]);

$verification = VerificationResponse::fromArray([
    'reference' => 'ORDER-001',
    'provider_reference' => 'ps_ref_123',
    'status' => 'successful',
    'amount' => 1500000,
    'currency' => 'NGN',
    'gateway' => 'paystack',
]);

$verification->isSuccessful(); // true
```

### Payment Manager & Facade (`SkyHacker\LaravelPayments\Facades\Payment`)

Use the `Payment` facade or resolve `PaymentManager` from the container to inspect gateways or register custom drivers:

```php
use Illuminate\Contracts\Container\Container;
use SkyHacker\LaravelPayments\Contracts\PaymentGatewayInterface;
use SkyHacker\LaravelPayments\Facades\Payment;

Payment::getDefaultDriver();
Payment::hasGateway('paystack');
Payment::registeredGateways();

Payment::registerGateway('custom', function (Container $app, array $config): PaymentGatewayInterface {
    // Return an instance implementing PaymentGatewayInterface
});
```

### HTTP Client & Exceptions (`HttpClientFactory`, `ApiResponse`, `GatewayException`)

`HttpClientFactory` builds JSON HTTP clients with configured timeouts, wraps transport errors in `GatewayException`, and returns an `ApiResponse` helper with `successful()`, `failed()`, `get()`, and `throwIfFailed($gateway)`.

## Testing

Run the Pest test suite:

```powershell
.\vendor\bin\pest
```

When adding new classes or updating `autoload-dev` in `composer.json`, regenerate the autoloader first:

```powershell
composer dump-autoload
.\vendor\bin\pest
```

## Roadmap

- **Phase 1 & 2 (Completed)**: Package service provider, facade, manager, `PaymentStatus` enum, `Money` value object, DTOs, `GatewayException`, and `HttpClientFactory`.
- **Phase 3 (Next)**: Base abstract gateway (`AbstractGateway`), driver implementations (`Paystack`, `Flutterwave`, `Stripe`, `Monnify`, `Interswitch`), webhook handling, and end-to-end Laravel app verification.