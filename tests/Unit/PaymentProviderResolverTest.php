<?php

use Coverterror\PaymentOS\Models\PaymentProviderConfiguration;
use Coverterror\PaymentOS\Services\PaymentProviderResolver;

it('prefers explicit providers and falls back to configured drivers', function () {
    PaymentProviderConfiguration::query()->create([
        'name' => 'moyasar-live',
        'driver' => 'moyasar',
        'display_name' => 'Moyasar Live',
        'environment' => 'live',
        'is_active' => true,
        'config' => ['secret_key' => 'sk_live'],
        'priority' => 1,
    ]);

    $resolver = app(PaymentProviderResolver::class);

    expect($resolver->resolve(['provider' => 'moyasar-live'])->name)->toBe('moyasar-live');
    expect($resolver->resolve(['provider' => 'testing'])->driver)->toBe('testing');
});
