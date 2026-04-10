<?php

namespace Coverterror\PaymentOS\Services;

use Illuminate\Database\Eloquent\Model;

class PaymentCanceller
{
    public function __construct(
        protected PaymentDriverManager $driverManager,
        protected PaymentResponseSynchronizer $responseSynchronizer,
        protected TransactionRecorder $transactionRecorder,
    ) {}

    public function cancel(Model $payment, array $payload = []): Model
    {
        $response = $this->driverManager->driver($payment)->void($payment, $payload);
        $payment = $this->responseSynchronizer->syncTransaction($payment, $response, 'payment_cancelled');

        $this->transactionRecorder->record($payment, 'void', $response->transactionStatus, [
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
