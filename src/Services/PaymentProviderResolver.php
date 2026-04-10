<?php

namespace Coverterror\PaymentOS\Services;

use Coverterror\PaymentOS\Concerns\ResolvesConfiguredModels;
use Coverterror\PaymentOS\Exceptions\ProviderConfigurationNotFound;
use Coverterror\PaymentOS\Models\PaymentProviderConfiguration;

class PaymentProviderResolver
{
    use ResolvesConfiguredModels;

    public function resolve(array $context = []): PaymentProviderConfiguration
    {
        $explicit = $context['provider']
            ?? data_get($context, 'payment.options.provider_configuration')
            ?? data_get($context, 'payment.provider');

        if ($explicit !== null) {
            return $this->normalizeResolvedProvider($explicit);
        }

        if ($resolverClass = config('paymentos.provider_resolver')) {
            $resolved = app($resolverClass)->resolve($context);

            if ($resolved !== null) {
                return $this->normalizeResolvedProvider($resolved);
            }
        }

        if ($tenantResolverClass = config('paymentos.tenant_resolver')) {
            $resolved = app($tenantResolverClass)->resolve($context);

            if ($resolved !== null) {
                return $this->normalizeResolvedProvider($resolved);
            }
        }

        return $this->normalizeResolvedProvider(config('paymentos.default_provider'));
    }

    protected function normalizeResolvedProvider(mixed $resolved): PaymentProviderConfiguration
    {
        $providerModel = $this->configuredModel('provider_configuration');

        if ($resolved instanceof $providerModel) {
            return $resolved;
        }

        if (is_string($resolved)) {
            return $this->resolveByName($resolved);
        }

        if (is_array($resolved)) {
            if (isset($resolved['provider'])) {
                return $this->normalizeResolvedProvider($resolved['provider']);
            }

            if (isset($resolved['name']) || isset($resolved['driver'])) {
                return $this->makeVirtualProvider(
                    name: (string) ($resolved['name'] ?? $resolved['driver']),
                    driver: (string) ($resolved['driver'] ?? $resolved['name']),
                    config: $resolved['config'] ?? [],
                    displayName: (string) ($resolved['display_name'] ?? $resolved['name'] ?? $resolved['driver']),
                );
            }
        }

        throw new ProviderConfigurationNotFound('Unable to resolve a payment provider configuration.');
    }

    protected function resolveByName(string $name): PaymentProviderConfiguration
    {
        $model = $this->configuredModel('provider_configuration');

        $provider = $model::query()
            ->where('is_active', true)
            ->where('name', $name)
            ->first();

        if ($provider instanceof PaymentProviderConfiguration) {
            return $provider;
        }

        $provider = $model::query()
            ->where('is_active', true)
            ->where('driver', $name)
            ->orderBy('priority')
            ->first();

        if ($provider instanceof PaymentProviderConfiguration) {
            return $provider;
        }

        if (config("paymentos.drivers.{$name}") !== null) {
            return $this->makeVirtualProvider(
                name: $name,
                driver: $name,
                config: config("paymentos.drivers.{$name}", []),
                displayName: (string) data_get(config("paymentos.drivers.{$name}"), 'name', $name),
            );
        }

        throw new ProviderConfigurationNotFound("Payment provider [{$name}] is not configured.");
    }

    protected function makeVirtualProvider(string $name, string $driver, array $config = [], ?string $displayName = null): PaymentProviderConfiguration
    {
        $provider = new PaymentProviderConfiguration;
        $provider->forceFill([
            'name' => $name,
            'driver' => $driver,
            'display_name' => $displayName ?? $name,
            'is_active' => true,
            'environment' => data_get($config, 'environment', app()->environment('production') ? 'live' : 'test'),
            'config' => array_merge(config("paymentos.drivers.{$driver}", []), $config),
            'priority' => data_get($config, 'priority', 100),
        ]);

        return $provider;
    }
}
