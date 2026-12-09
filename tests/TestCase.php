<?php

namespace SkyHacker\LaravelPayments\Tests;

use Orchestra\Testbench\TestCase as OrchestraTestCase;
use SkyHacker\LaravelPayments\PaymentServiceProvider;

abstract class TestCase extends OrchestraTestCase
{
    /**
     * @param  \Illuminate\Foundation\Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            PaymentServiceProvider::class,
        ];
    }
}