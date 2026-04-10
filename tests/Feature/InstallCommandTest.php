<?php

it('publishes config, migrations, and the optional routes stub', function () {
    $this->artisan('paymentos:install', ['--with-routes' => true])
        ->assertSuccessful();

    expect(file_exists(config_path('paymentos.php')))->toBeTrue();
    expect(file_exists(base_path('routes/paymentos.php')))->toBeTrue();
    expect(glob(database_path('migrations/*create_payments_table.php')))->not->toBeEmpty();

    foreach ([
        'create_payments_table.php',
        'create_payment_transactions_table.php',
        'create_payment_method_snapshots_table.php',
        'create_payment_provider_configurations_table.php',
        'create_payment_webhook_logs_table.php',
        'create_payment_idempotency_keys_table.php',
        'create_payment_audits_table.php',
    ] as $suffix) {
        foreach (glob(database_path("migrations/*{$suffix}")) ?: [] as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }

    @unlink(config_path('paymentos.php'));
    @unlink(base_path('routes/paymentos.php'));
});
