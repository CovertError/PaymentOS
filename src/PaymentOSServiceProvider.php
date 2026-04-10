<?php

namespace Coverterror\PaymentOS;

use Coverterror\PaymentOS\Commands\InstallPaymentOSCommand;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

class PaymentOSServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/paymentos.php', 'paymentos');

        $this->app->singleton(PaymentOSManager::class);
        $this->app->alias(PaymentOSManager::class, 'paymentos');

        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallPaymentOSCommand::class,
            ]);
        }
    }

    public function boot(Router $router): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->publishes([
            __DIR__.'/../config/paymentos.php' => config_path('paymentos.php'),
        ], 'paymentos-config');

        $this->publishes([
            __DIR__.'/../stubs/paymentos-routes.stub' => base_path('routes/paymentos.php'),
        ], 'paymentos-routes');

        if (method_exists($this, 'publishesMigrations')) {
            $this->publishesMigrations([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'paymentos-migrations');
        } else {
            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'paymentos-migrations');
        }

        $router->bind('payment', function (string|int $value) {
            $model = config('paymentos.models.payment');

            return $model::query()
                ->where(function ($query) use ($value): void {
                    if (is_numeric($value)) {
                        $query->orWhereKey($value);
                    }

                    $query->orWhere('uuid', $value)
                        ->orWhere('reference', $value);
                })
                ->firstOrFail();
        });
    }
}
