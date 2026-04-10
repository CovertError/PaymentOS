<?php

namespace Coverterror\PaymentOS\Commands;

use Coverterror\PaymentOS\PaymentOSServiceProvider;
use Illuminate\Console\Command;

class InstallPaymentOSCommand extends Command
{
    protected $signature = 'paymentos:install {--with-routes : Publish a ready-to-mount routes/paymentos.php stub}';

    protected $description = 'Publish PaymentOS configuration, migrations, and an optional routes stub.';

    public function handle(): int
    {
        $this->call('vendor:publish', [
            '--provider' => PaymentOSServiceProvider::class,
            '--tag' => 'paymentos-config',
        ]);

        $this->call('vendor:publish', [
            '--provider' => PaymentOSServiceProvider::class,
            '--tag' => 'paymentos-migrations',
        ]);

        if ($this->option('with-routes')) {
            $this->call('vendor:publish', [
                '--provider' => PaymentOSServiceProvider::class,
                '--tag' => 'paymentos-routes',
            ]);
        }

        $this->components->info('PaymentOS assets published successfully.');
        $this->line('Mount the routes manually wherever they belong in your host app.');

        if (! $this->option('with-routes')) {
            $this->line('Re-run with `--with-routes` if you want a `routes/paymentos.php` stub.');
        }

        return self::SUCCESS;
    }
}
