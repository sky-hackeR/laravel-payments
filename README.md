# Laravel Payments

`skyhacker/laravel-payments` provides a Laravel manager and contract for payment gateways, along with money and payment DTOs and an HTTP client.

Paystack is currently the only supported and integration-tested gateway. Flutterwave, Stripe Checkout, Monnify, and Interswitch drivers are experimental and actively being developed and tested; they may not work end-to-end and are not supported for production use.

It handles gateway API calls for payment initialization and verification. It is not a complete checkout or order-management system.

## Requirements

- PHP 8.2+
- Laravel 8, 9, 10, 11, 12, or 13

Laravel 8 is no longer maintained upstream. Package compatibility does not provide framework security updates; use a maintained Laravel version for production where possible.

## Installation

```bash
composer require skyhacker/laravel-payments
php artisan vendor:publish --tag=payments-config
```

Laravel discovers the package service provider and the `Payment` facade automatically. If `config/payments.php` already exists, merge the package settings instead of overwriting the application configuration.

## Enable a Gateway

All built-in gateways are disabled by default, and no default gateway is selected. Only Paystack is currently supported. The other drivers can be enabled for development and testing, but should not be used in production.

When a built-in gateway is enabled in `config/payments.php`, the package registers it automatically. No gateway class import or application service-provider registration is needed.

For example:

```dotenv
PAYMENT_GATEWAY=paystack
PAYMENT_PAYSTACK_ENABLED=true
PAYSTACK_SECRET_KEY=sk_test_...
```

| Gateway | Status | Enable flag | Required credentials |
| --- | --- | --- | --- |
| Paystack | Supported | `PAYMENT_PAYSTACK_ENABLED` | `PAYSTACK_SECRET_KEY` |
| Flutterwave | Supported | `PAYMENT_FLUTTERWAVE_ENABLED` | `FLUTTERWAVE_SECRET_KEY` |
| Stripe Checkout | Experimental | `PAYMENT_STRIPE_ENABLED` | `STRIPE_SECRET_KEY` |
| Monnify | Experimental | `PAYMENT_MONNIFY_ENABLED` | `MONNIFY_API_KEY`, `MONNIFY_SECRET_KEY`, `MONNIFY_CONTRACT_CODE` |
| Interswitch Paybill | Experimental | `PAYMENT_INTERSWITCH_ENABLED` | `INTERSWITCH_MERCHANT_CODE`, `INTERSWITCH_PAY_ITEM_ID` |

Base URLs and HTTP timeouts can be changed in the published configuration. Monnify and Interswitch default to sandbox URLs. If a gateway is disabled or not registered, resolving it throws `GatewayNotFoundException`; the manager does not silently choose another gateway.

To see which gateways are enabled and registered in the current Laravel configuration, run:

```bash
php artisan payments:status
```

## Initialize and Verify Payments

```php
use SkyHacker\LaravelPayments\DTOs\PaymentRequest;
use SkyHacker\LaravelPayments\DTOs\VerificationRequest;
use SkyHacker\LaravelPayments\Facades\Payment;

$payment = Payment::initialize(
    PaymentRequest::make()
        ->email('customer@example.com')
        ->amount('1500.00', 'NGN')
        ->reference('ORDER-001')
        ->callbackUrl(route('payments.callback'))
        ->customerName('Ada Lovelace')
        ->description('Order 1001')
        ->metadata(['order_id' => 1001])
        ->build(),
    'paystack',
);

// Save the reference, provider reference, amount, and currency with your order.
$verification = Payment::verify(new VerificationRequest(
    reference: $payment->reference,
    money: $payment->money,
    providerReference: $payment->providerReference,
), 'paystack');

if ($verification->isSuccessful()) {
    // Apply your application's fulfillment rules.
}
```

This common API builds provider-specific payloads inside the package and returns `PaymentResponse` and `VerificationResponse` objects. `PaymentResponse` includes a normalized reference, provider reference, checkout URL, pending status, amount, currency, and the raw provider response. `VerificationResponse` includes a normalized status and the raw verification response.

Some providers verify using their own transaction or session ID rather than the merchant reference. Pass the canonical reference, provider reference (when available), and original amount back in `VerificationRequest`; the package selects the provider-specific identifier. Interswitch verification also uses the original amount from `money`.

### Application Controllers and Services

The package does not prescribe an application architecture. Use one controller for every gateway, separate controllers by gateway, or put payment orchestration in an application service. Each can call the same `Payment::initialize()` and `Payment::verify()` API; provider request mapping belongs to the package, while application-specific order rules belong to the host app. A service layer can call the facade and keep controllers focused on HTTP validation and responses.

The host app must still create and update its own payment/order record:

1. Create a unique merchant reference and initialize the payment with `PaymentRequest`.
2. Save the reference, gateway, amount, currency, checkout URL, provider reference (when available), and raw response.
3. Redirect the customer to the returned checkout URL.
4. On the provider return, use the merchant reference to find the local record, save any provider transaction ID, then call `Payment::verify()` with a `VerificationRequest`.
5. Update the local status from the verification response. Do not mark an order paid based only on a browser callback.

Flutterwave's hosted checkout can return a successful response with `data.link` but no transaction ID. Its return callback supplies `tx_ref` and `transaction_id`: use `tx_ref` to find the local attempt, save `transaction_id` as `providerReference`, and only then verify. Do not try to verify before the callback provides that ID.

For less common provider features, pass provider-specific fields through `PaymentRequestBuilder::options()`. Most applications should not need to construct provider payloads themselves. The lower-level `Payment::gateway()->initialize($array)` and `verify($reference)` methods remain available for custom integrations and return raw provider arrays.

### Payment Statuses

The normalized API returns the package's `PaymentStatus` enum. A newly initialized payment has `PaymentStatus::PENDING`; verification maps provider lifecycle statuses into the enum. The raw provider response remains available as `raw`. In particular, Paystack's top-level `status` is a boolean indicating whether the API request succeeded; it is **not** the payment lifecycle status.

| Gateway | Provider status field mapped by the package |
| --- | --- |
| Paystack | `data.status` |
| Flutterwave | `data.status` |
| Stripe Checkout | `payment_status` |
| Monnify | `responseBody.paymentStatus` |
| Interswitch | `ResponseCode` (`00` means successful) |

The enum cases are `PENDING`, `PROCESSING`, `SUCCESSFUL`, `FAILED`, `CANCELLED`, `ABANDONED`, `REVERSED`, and `UNKNOWN`. The host application remains responsible for deciding what each status means for its orders and fulfillment.

Gateway registration is automatic, but PHP does not add `use` statements to application files. Import package classes when referring to them by short name, or use their fully qualified names. The normalized response lets most application code avoid importing the status enum:

```php
$status = $verification->status->value;
```

For Interswitch, the common request takes major units (for example, `'1500.00'` NGN); the package converts this to the required minor-unit amount. Verification uses the original amount from `VerificationRequest`. NGN maps to Interswitch currency code `566`. For other currencies, pass the numeric ISO currency code as the `currencyCode` request option. This driver is experimental.

Monnify keeps its access token on the gateway instance, uses the reported expiry with a 60-second margin, and retries once with a new token after HTTP 401. Tokens are not stored in Laravel's shared cache.

## Money and DTOs

`Money` stores integer minor units with a three-letter currency code:

```php
use SkyHacker\LaravelPayments\Support\Money;

$money = Money::fromMajor('1500.00', 'NGN');
$money->minorAmount; // 150000
$money->toMajorString(); // "1500.00"
```

Use decimal strings for user-entered amounts. Non-zero precision beyond the currency's supported scale is rejected instead of truncated; extra trailing zeroes are accepted. `Money::fromMinor()` is available when the amount is already in minor units. The helper has explicit zero- and three-decimal currency lists and treats other currencies as two-decimal.

`PaymentRequest`, `VerificationRequest`, `PaymentResponse`, `VerificationResponse`, and `PaymentStatus` form the provider-neutral API. The raw gateway methods remain available when an application needs direct access to provider-specific behavior.

## Custom Gateways

Generate a starter class with:

```bash
php artisan make:payment-gateway AcmeGateway
```

Implement `PaymentGatewayInterface`, then add the class to `config/payments.php` under `gateways`:

```php
'acme' => [
    'enabled' => (bool) env('PAYMENT_ACME_ENABLED', false),
    'driver' => \App\Payments\Gateways\AcmeGateway::class,
],
```

When enabled, the package auto-registers the configured class. It must be autoloadable by the host application's Composer setup. The generator prints this configuration step after creating the stub. `Payment::registerGateway()` remains available for gateways that must be registered dynamically at runtime.

## Webhooks

Generate a controller starter with:

```bash
php artisan payments:install-webhook
```

The generated controller returns HTTP 501 until implemented. The package does not register webhook routes, verify signatures, or process events. Before processing production webhooks, verify the provider's signature against the raw request body, apply replay protections where supported, and make event handling idempotent. Verify transaction status, reference, currency, and amount before fulfilling an order.

## Errors and Testing

Gateway transport errors, failed HTTP responses, and recognized provider rejections raise `GatewayException`. An unregistered gateway raises `GatewayNotFoundException`. Successful HTTP responses are not fully schema-validated; check required response fields before using them.

Run the package tests from the package directory:

```powershell
.\vendor\bin\pest --compact
```

Use Laravel's `Http::fake()` and `Http::preventStrayRequests()` in application tests. Do not use live payment credentials or create real charges in automated tests.

## Limitations

The package does not provide order persistence, payment-attempt models, checkout pages, application controllers, fulfillment logic, webhook processing, refunds, payouts, subscriptions, or card vaulting. The host application still owns its order/payment records and business decisions, but does not need separate provider service classes for the built-in gateways. Automated tests use HTTP fakes and do not certify live integrations. Only Paystack and Flutterwave are currently supported for application use; do not treat tests of experimental drivers as production readiness.
