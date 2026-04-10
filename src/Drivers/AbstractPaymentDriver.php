<?php

namespace Coverterror\PaymentOS\Drivers;

use Coverterror\PaymentOS\Models\PaymentProviderConfiguration;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Throwable;

abstract class AbstractPaymentDriver
{
    public function __construct(
        protected array $config = [],
        protected ?PaymentProviderConfiguration $providerConfiguration = null,
    ) {}

    protected function config(string $key, mixed $default = null): mixed
    {
        return data_get($this->config, $key, $default);
    }

    protected function providerName(): string
    {
        return $this->providerConfiguration?->name ?? $this->config('name', 'driver');
    }

    protected function jsonHttpClient(): PendingRequest
    {
        $request = Http::acceptJson()
            ->asJson()
            ->timeout((int) $this->config('timeout', 15));

        if ($baseUrl = $this->config('base_url')) {
            $request = $request->baseUrl(rtrim($baseUrl, '/'));
        }

        if ($secretKey = $this->config('secret_key')) {
            $request = $request->withBasicAuth($secretKey, '');
        }

        return $request;
    }

    protected function exceptionResponse(Throwable $exception): array
    {
        if ($exception instanceof RequestException && $exception->response !== null) {
            return $exception->response->json() ?? [];
        }

        return [
            'message' => $exception->getMessage(),
        ];
    }

    protected function header(array $headers, string $key): ?string
    {
        $value = data_get($headers, strtolower($key))
            ?? data_get($headers, $key)
            ?? data_get($headers, strtoupper($key));

        if (is_array($value)) {
            return isset($value[0]) ? (string) $value[0] : null;
        }

        return is_scalar($value) ? (string) $value : null;
    }
}
