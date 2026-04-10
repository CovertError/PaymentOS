<?php

namespace Coverterror\PaymentOS\Services;

use Illuminate\Database\Eloquent\Model;

class PaymentCapturer
{
    public function __construct(
        protected PaymentDriverManager $driverManager,
        protected PaymentResponseSynchronizer $responseSynchronizer,
        protected TransactionRecorder $transactionRecorder,
        protected IdempotencyManager $idempotencyManager,
    ) {}

    public function capture(Model $payment, ?int $amount = null, array $payload = []): Model
    {
        $record = $this->idempotencyRecord($payment, $amount, $payload);

        if ($record?->processed_at !== null && data_get($record->meta, 'payment_id')) {
            return $payment->refresh();
        }

        $response = $this->driverManager->driver($payment)->capture($payment, $amount, $payload);
        $payment = $this->responseSynchronizer->syncTransaction($payment, $response, 'payment_captured');

        $this->transactionRecorder->record($payment, 'capture', $response->transactionStatus, [
            'amount' => $response->amount ?? $amount ?? $payment->amount,
            'currency' => $response->currency ?? $payment->currency,
            'provider' => $payment->provider,
            'provider_transaction_id' => $response->providerTransactionId,
            'raw_request' => $response->rawRequest,
            'raw_response' => $response->rawResponse,
            'failure_reason' => $response->failureReason,
        ]);

        if ($record !== null) {
            $this->idempotencyManager->complete($record, [
                'payment_id' => $payment->getKey(),
                'status' => $payment->status->value,
            ]);
        }

        return $payment->refresh();
    }

    protected function idempotencyRecord(Model $payment, ?int $amount, array $payload): ?Model
    {
        $idempotencyKey = $payload['idempotency_key'] ?? null;

        if (! is_string($idempotencyKey) || $idempotencyKey === '') {
            return null;
        }

        return $this->idempotencyManager->claim(
            "capture-payment:{$payment->getKey()}",
            $idempotencyKey,
            ['amount' => $amount, 'payload' => $payload],
        );
    }
}
