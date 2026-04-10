<?php

namespace Coverterror\PaymentOS\Services;

use Coverterror\PaymentOS\Concerns\ResolvesConfiguredModels;
use Coverterror\PaymentOS\DTOs\DriverTransactionResponse;
use Coverterror\PaymentOS\Events\WebhookProcessingFailed;
use Coverterror\PaymentOS\Models\WebhookLog;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class WebhookProcessor
{
    use ResolvesConfiguredModels;

    public function __construct(
        protected PaymentDriverManager $driverManager,
        protected PaymentResponseSynchronizer $responseSynchronizer,
        protected TransactionRecorder $transactionRecorder,
        protected IdempotencyManager $idempotencyManager,
    ) {}

    public function process(WebhookLog $webhookLog, mixed $providerConfiguration): WebhookLog
    {
        try {
            $driver = $this->driverManager->driver($providerConfiguration);
            $parsed = $driver->parseWebhook($webhookLog->payload ?? [], $webhookLog->headers ?? []);
            $record = $this->idempotencyManager->claim(
                "webhook:{$webhookLog->provider}",
                $parsed->providerEventId ?? sha1(json_encode($webhookLog->payload)),
                $webhookLog->payload ?? [],
            );

            if ($record->processed_at !== null) {
                $webhookLog->forceFill([
                    'processed' => true,
                    'processed_at' => now(),
                    'event_name' => $parsed->eventName,
                    'payment_id' => data_get($record->meta, 'payment_id'),
                    'transaction_id' => data_get($record->meta, 'transaction_id'),
                ])->save();

                return $webhookLog->refresh();
            }

            $payment = $this->locatePayment($parsed->providerPaymentId);
            $payment = $this->responseSynchronizer->syncTransaction(
                $payment,
                new DriverTransactionResponse(
                    paymentStatus: $parsed->paymentStatus,
                    transactionStatus: $parsed->transactionStatus,
                    providerPaymentId: $parsed->providerPaymentId,
                    providerTransactionId: $parsed->providerTransactionId,
                    providerEventId: $parsed->providerEventId,
                    amount: $parsed->amount,
                    currency: $parsed->currency,
                    failureReason: $parsed->failureReason,
                    rawRequest: $parsed->payload,
                    rawResponse: $parsed->payload,
                    metadata: $parsed->metadata,
                    paymentMethod: $parsed->paymentMethod,
                ),
                'webhook_processed',
            );

            $transaction = $this->transactionRecorder->record($payment, $parsed->transactionType, $parsed->transactionStatus, [
                'amount' => $parsed->amount ?? $payment->amount,
                'currency' => $parsed->currency ?? $payment->currency,
                'provider' => $payment->provider,
                'provider_transaction_id' => $parsed->providerTransactionId,
                'provider_event_id' => $parsed->providerEventId,
                'raw_request' => $parsed->payload,
                'raw_response' => $parsed->payload,
                'failure_reason' => $parsed->failureReason,
            ]);

            $webhookLog->forceFill([
                'event_name' => $parsed->eventName,
                'provider_event_id' => $parsed->providerEventId,
                'processed' => true,
                'processed_at' => now(),
                'payment_id' => $payment->getKey(),
                'transaction_id' => $transaction->getKey(),
                'error_message' => null,
            ])->save();

            $this->idempotencyManager->complete($record, [
                'payment_id' => $payment->getKey(),
                'transaction_id' => $transaction->getKey(),
            ]);
        } catch (Throwable $exception) {
            $webhookLog->forceFill([
                'processed' => false,
                'error_message' => $exception->getMessage(),
            ])->save();

            event(new WebhookProcessingFailed($webhookLog, $exception->getMessage()));
        }

        return $webhookLog->refresh();
    }

    protected function locatePayment(?string $providerPaymentId): Model
    {
        $paymentClass = $this->configuredModel('payment');

        return $paymentClass::query()
            ->where('provider_payment_id', $providerPaymentId)
            ->firstOrFail();
    }
}
