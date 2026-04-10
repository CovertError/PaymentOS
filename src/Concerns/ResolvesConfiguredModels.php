<?php

namespace Coverterror\PaymentOS\Concerns;

use Illuminate\Database\Eloquent\Model;

trait ResolvesConfiguredModels
{
    protected function configuredModel(string $key): string
    {
        return config("paymentos.models.{$key}");
    }

    protected function newConfiguredModel(string $key): Model
    {
        $model = $this->configuredModel($key);

        return new $model;
    }
}
