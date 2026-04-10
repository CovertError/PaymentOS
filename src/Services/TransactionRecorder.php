<?php

namespace Coverterror\PaymentOS\Services;

use Coverterror\PaymentOS\Concerns\ResolvesConfiguredModels;
use Coverterror\PaymentOS\Enums\TransactionStatus;
use Coverterror\PaymentOS\Enums\TransactionType;
use Illuminate\Database\Eloquent\Model;

class TransactionRecorder
{
    use ResolvesConfiguredModels;

    public function record(Model $payment, TransactionType|string $type, TransactionStatus|string $status, array $attributes = []): Model
    {
        $model = $this->configuredModel('transaction');
        $statusValue = $status instanceof TransactionStatus ? $status->value : $status;
        $typeValue = $type instanceof TransactionType ? $type->value : $type;

        return $model::query()->create([
            'payment_id' => $payment->getKey(),
            'type' => $typeValue,
            'status' => $statusValue,
            'amount' => $attributes['amount'] ?? null,
            'currency' => $attributes['currency'] ?? null,
            'provider' => $attributes['provider'] ?? $payment->provider,
            'provider_transaction_id' => $attributes['provider_transaction_id'] ?? null,
            'provider_event_id' => $attributes['provider_event_id'] ?? null,
            'raw_request' => $attributes['raw_request'] ?? null,
            'raw_response' => $attributes['raw_response'] ?? null,
            'failure_reason' => $attributes['failure_reason'] ?? null,
            'processed_at' => $statusValue === TransactionStatus::Pending->value ? null : now(),
        ]);
    }
}
