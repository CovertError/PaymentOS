<?php

namespace Coverterror\PaymentOS\Models;

class PaymentProviderConfiguration extends PaymentOSModel
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'config' => 'encrypted:array',
            'is_active' => 'boolean',
        ];
    }

    protected function tableConfigKey(): string
    {
        return 'provider_configurations';
    }

    public function mergedConfig(): array
    {
        return array_merge(
            config("paymentos.drivers.{$this->driver}", []),
            $this->config ?? [],
            [
                'name' => $this->name,
                'display_name' => $this->display_name,
                'environment' => $this->environment,
            ],
        );
    }
}
