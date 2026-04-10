<?php

namespace Coverterror\PaymentOS\Services;

use Coverterror\PaymentOS\Concerns\ResolvesConfiguredModels;
use Coverterror\PaymentOS\Events\WebhookReceived;
use Coverterror\PaymentOS\Exceptions\WebhookSignatureInvalid;
use Coverterror\PaymentOS\Models\WebhookLog;

class WebhookReceiver
{
    use ResolvesConfiguredModels;

    public function __construct(
        protected PaymentProviderResolver $providerResolver,
        protected PaymentDriverManager $driverManager,
        protected WebhookProcessor $processor,
    ) {}

    public function receive(string $provider, array $payload, array $headers = []): WebhookLog
    {
        $providerConfiguration = $this->providerResolver->resolve([
            'provider' => $provider,
        ]);

        $driver = $this->driverManager->driver($providerConfiguration);
        $signatureValid = $driver->validateWebhookSignature($payload, $headers);
        $model = $this->configuredModel('webhook_log');

        /** @var WebhookLog $webhookLog */
        $webhookLog = $model::query()->create([
            'provider' => $providerConfiguration->driver,
            'signature_valid' => $signatureValid,
            'payload' => $payload,
            'headers' => config('paymentos.logging.store_headers', true) ? $headers : null,
            'processed' => false,
        ]);

        event(new WebhookReceived($webhookLog));

        if (! $signatureValid && config('paymentos.webhook_signing.strict', true)) {
            $webhookLog->forceFill([
                'error_message' => 'Invalid webhook signature.',
            ])->save();

            throw new WebhookSignatureInvalid('The webhook signature is invalid.');
        }

        return $this->processor->process($webhookLog, $providerConfiguration);
    }
}
