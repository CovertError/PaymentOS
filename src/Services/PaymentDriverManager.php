<?php

namespace Coverterror\PaymentOS\Services;

use Coverterror\PaymentOS\Contracts\PaymentDriver;
use Coverterror\PaymentOS\Exceptions\DriverConfigurationException;
use Coverterror\PaymentOS\Models\PaymentProviderConfiguration;
use Illuminate\Database\Eloquent\Model;

class PaymentDriverManager
{
    public function __construct(protected PaymentProviderResolver $resolver) {}

    public function driver(Model|PaymentProviderConfiguration|string|array|null $provider = null, array $context = []): PaymentDriver
    {
        $providerConfiguration = $provider instanceof PaymentProviderConfiguration
            ? $provider
            : $this->resolver->resolve($this->normalizeContext($provider, $context));

        $driverClass = data_get($providerConfiguration->mergedConfig(), 'class');

        if (! is_string($driverClass) || $driverClass === '') {
            throw new DriverConfigurationException("Driver class for [{$providerConfiguration->driver}] is not configured.");
        }

        return app()->make($driverClass, [
            'config' => $providerConfiguration->mergedConfig(),
            'providerConfiguration' => $providerConfiguration,
        ]);
    }

    protected function normalizeContext(Model|string|array|null $provider, array $context): array
    {
        if ($provider instanceof Model) {
            return array_merge($context, [
                'payment' => $provider,
                'provider' => data_get($provider, 'options.provider_configuration') ?? $provider->provider,
            ]);
        }

        if (is_string($provider)) {
            return array_merge($context, ['provider' => $provider]);
        }

        if (is_array($provider)) {
            return array_merge($provider, $context);
        }

        return $context;
    }
}
