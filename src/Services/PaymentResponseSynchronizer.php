<?php

namespace Coverterror\PaymentOS\Services;

use Coverterror\PaymentOS\Concerns\ResolvesConfiguredModels;
use Coverterror\PaymentOS\DTOs\DriverPaymentResponse;
use Coverterror\PaymentOS\DTOs\DriverTransactionResponse;
use Coverterror\PaymentOS\DTOs\DriverVerificationResponse;
use Illuminate\Database\Eloquent\Model;

class PaymentResponseSynchronizer
{
    use ResolvesConfiguredModels;

    public function __construct(protected PaymentStateMachine $stateMachine) {}

    public function syncCreation(Model $payment, DriverPaymentResponse $response): Model
    {
        $payment->forceFill([
            'provider_payment_id' => $response->providerPaymentId ?? $payment->provider_payment_id,
            'provider_reference' => $response->providerReference ?? $payment->provider_reference,
            'redirect_url' => $response->redirectUrl ?? $payment->redirect_url,
            'failure_reason' => $response->failureReason,
            'options' => $this->mergedOptions($payment->options ?? [], $response->options, $response->metadata),
        ])->save();

        $this->syncPaymentMethod($payment, $response->paymentMethod);

        return $this->stateMachine->transition($payment, $response->status, [
            'action' => 'payment_created',
        ]);
    }

    public function syncTransaction(Model $payment, DriverTransactionResponse $response, string $action): Model
    {
        $payment->forceFill([
            'provider_payment_id' => $response->providerPaymentId ?? $payment->provider_payment_id,
            'provider_reference' => $response->providerReference ?? $payment->provider_reference,
            'failure_reason' => $response->failureReason,
            'options' => $this->mergedOptions($payment->options ?? [], [], $response->metadata),
        ])->save();

        $this->syncPaymentMethod($payment, $response->paymentMethod);

        return $this->stateMachine->transition($payment, $response->paymentStatus, [
            'action' => $action,
        ]);
    }

    public function syncVerification(Model $payment, DriverVerificationResponse $response, string $action): Model
    {
        $payment->forceFill([
            'provider_payment_id' => $response->providerPaymentId ?? $payment->provider_payment_id,
            'provider_reference' => $response->providerReference ?? $payment->provider_reference,
            'failure_reason' => $response->failureReason,
            'options' => $this->mergedOptions($payment->options ?? [], [], $response->metadata),
        ])->save();

        $this->syncPaymentMethod($payment, $response->paymentMethod);

        return $this->stateMachine->transition($payment, $response->paymentStatus, [
            'action' => $action,
        ]);
    }

    protected function syncPaymentMethod(Model $payment, array $paymentMethod): void
    {
        if ($paymentMethod === []) {
            return;
        }

        $model = $this->configuredModel('payment_method_snapshot');

        $model::query()->updateOrCreate(
            ['payment_id' => $payment->getKey()],
            [
                'provider_method_type' => $paymentMethod['provider_method_type'] ?? null,
                'brand' => $paymentMethod['brand'] ?? null,
                'last_four' => $paymentMethod['last_four'] ?? null,
                'expiry_month' => $paymentMethod['expiry_month'] ?? null,
                'expiry_year' => $paymentMethod['expiry_year'] ?? null,
                'token_reference' => $paymentMethod['token_reference'] ?? null,
                'fingerprint' => $paymentMethod['fingerprint'] ?? null,
            ],
        );
    }

    protected function mergedOptions(array $currentOptions, array $responseOptions, array $metadata): array
    {
        return array_replace_recursive($currentOptions, $responseOptions, [
            'provider_meta' => array_merge($currentOptions['provider_meta'] ?? [], $metadata),
        ]);
    }
}
