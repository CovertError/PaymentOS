<?php

namespace Tests;

use Coverterror\PaymentOS\PaymentOSServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            PaymentOSServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('paymentos.default_provider', 'testing');
    }

    protected function defineRoutes($router): void
    {
        $router->middleware('api')->prefix('api')->group(__DIR__.'/../routes/api.php');
    }

    protected function beforeRefreshingDatabase()
    {
        $suffixes = [
            'create_payments_table.php',
            'create_payment_transactions_table.php',
            'create_payment_method_snapshots_table.php',
            'create_payment_provider_configurations_table.php',
            'create_payment_webhook_logs_table.php',
            'create_payment_idempotency_keys_table.php',
            'create_payment_audits_table.php',
        ];

        foreach ($suffixes as $suffix) {
            foreach (glob(database_path("migrations/*{$suffix}")) ?: [] as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
        }
    }
}
