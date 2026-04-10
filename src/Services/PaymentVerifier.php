<?php

namespace Coverterror\PaymentOS\Services;

use Coverterror\PaymentOS\Enums\TransactionType;
use Illuminate\Database\Eloquent\Model;

class PaymentVerifier
{
    public function __construct(
        protected PaymentDriverManager $driverManager,
        protected PaymentResponseSynchronizer $responseSynchronizer,
        protected TransactionRecorder $transactionRecorder,
    ) {}

    public function verify(Model $payment, array $payload = []): Model
    {
        $response = $this->driverManager->driver($payment)->verify($payment, $payload);
        $payment = $this->responseSynchronizer->syncVerification($payment, $response, 'payment_verified');

        $this->transactionRecorder->record($payment, TransactionType::Verification, $response->transactionStatus, [
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'provider' => $payment->provider,
            'provider_transaction_id' => $response->providerTransactionId,
            'raw_request' => $payload,
            'raw_response' => $response->rawResponse,
            'failure_reason' => $response->failureReason,
        ]);

        return $payment->refresh();
    }

    public function authorize(Model $payment, array $payload = []): Model
    {
        $response = $this->driverManager->driver($payment)->authorize($payment, $payload);
        $payment = $this->responseSynchronizer->syncTransaction($payment, $response, 'payment_authorized');

        $this->transactionRecorder->record($payment, TransactionType::Authorization, $response->transactionStatus, [
            'amount' => $response->amount ?? $payment->amount,
            'currency' => $response->currency ?? $payment->currency,
            'provider' => $payment->provider,
            'provider_transaction_id' => $response->providerTransactionId,
            'raw_request' => $response->rawRequest,
            'raw_response' => $response->rawResponse,
            'failure_reason' => $response->failureReason,
        ]);

        return $payment->refresh();
    }
}
