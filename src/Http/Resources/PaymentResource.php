<?php

namespace Coverterror\PaymentOS\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'reference' => $this->reference,
            'merchant_reference' => $this->merchant_reference,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'status' => $this->status?->value ?? $this->status,
            'provider' => $this->provider,
            'provider_payment_id' => $this->provider_payment_id,
            'provider_reference' => $this->provider_reference,
            'customer_name' => $this->customer_name,
            'customer_email' => $this->customer_email,
            'customer_phone' => $this->customer_phone,
            'description' => $this->description,
            'metadata' => $this->metadata,
            'options' => $this->options,
            'redirect_url' => $this->redirect_url,
            'return_url' => $this->return_url,
            'callback_url' => $this->callback_url,
            'failure_reason' => $this->failure_reason,
            'authorized_at' => $this->authorized_at,
            'captured_at' => $this->captured_at,
            'failed_at' => $this->failed_at,
            'refunded_at' => $this->refunded_at,
            'cancelled_at' => $this->cancelled_at,
            'paid_at' => $this->paid_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'payment_method_snapshot' => $this->whenLoaded('paymentMethodSnapshot', fn () => [
                'provider_method_type' => $this->paymentMethodSnapshot?->provider_method_type,
                'brand' => $this->paymentMethodSnapshot?->brand,
                'last_four' => $this->paymentMethodSnapshot?->last_four,
                'expiry_month' => $this->paymentMethodSnapshot?->expiry_month,
                'expiry_year' => $this->paymentMethodSnapshot?->expiry_year,
                'token_reference' => $this->paymentMethodSnapshot?->token_reference,
                'fingerprint' => $this->paymentMethodSnapshot?->fingerprint,
            ]),
            'transactions' => TransactionResource::collection($this->whenLoaded('transactions')),
        ];
    }
}
