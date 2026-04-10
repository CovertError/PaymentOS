<?php

namespace Coverterror\PaymentOS\Support;

use Illuminate\Support\Facades\Route;

class RouteRegistrar
{
    public function register(array $attributes = []): void
    {
        Route::group($attributes, function (): void {
            require __DIR__.'/../../routes/api.php';
        });
    }
}
