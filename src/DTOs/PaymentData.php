<?php

namespace Coverterror\PaymentOS\DTOs;

use Illuminate\Database\Eloquent\Model;

class PaymentData
{
    public function __construct(
        public readonly int|float|string $amount,
        public readonly string $currency,
        public readonly ?string $description = null,
        public readonly ?string $provider = null,
        public readonly ?string $reference = null,
        public readonly ?string $merchantReference = null,
        public readonly ?string $redirectUrl = null,
        public readonly ?string $returnUrl = null,
        public readonly ?string $callbackUrl = null,
        public readonly ?string $customerName = null,
        public readonly ?string $customerEmail = null,
        public readonly ?string $customerPhone = null,
        public readonly array $metadata = [],
        public readonly array $options = [],
        public readonly Model|array|null $billable = null,
        public readonly Model|array|null $payable = null,
        public readonly Model|array|null $createdBy = null,
        public readonly array $context = [],
    ) {}

    public static function from(array $attributes): self
    {
        $customer = $attributes['customer'] ?? [];

        return new self(
            amount: $attributes['amount'],
            currency: $attributes['currency'] ?? config('paymentos.default_currency', 'SAR'),
            description: $attributes['description'] ?? null,
            provider: $attributes['provider'] ?? null,
            reference: $attributes['reference'] ?? null,
            merchantReference: $attributes['merchant_reference'] ?? null,
            redirectUrl: $attributes['redirect_url'] ?? null,
            returnUrl: $attributes['return_url'] ?? null,
            callbackUrl: $attributes['callback_url'] ?? null,
            customerName: $attributes['customer_name'] ?? $customer['name'] ?? null,
            customerEmail: $attributes['customer_email'] ?? $customer['email'] ?? null,
            customerPhone: $attributes['customer_phone'] ?? $customer['phone'] ?? null,
            metadata: $attributes['metadata'] ?? [],
            options: $attributes['options'] ?? [],
            billable: $attributes['billable'] ?? null,
            payable: $attributes['payable'] ?? null,
            createdBy: $attributes['created_by'] ?? null,
            context: $attributes['context'] ?? [],
        );
    }

    public function toArray(): array
    {
        return [
            'amount' => $this->amount,
            'currency' => $this->currency,
            'description' => $this->description,
            'provider' => $this->provider,
            'reference' => $this->reference,
            'merchant_reference' => $this->merchantReference,
            'redirect_url' => $this->redirectUrl,
            'return_url' => $this->returnUrl,
            'callback_url' => $this->callbackUrl,
            'customer_name' => $this->customerName,
            'customer_email' => $this->customerEmail,
            'customer_phone' => $this->customerPhone,
            'metadata' => $this->metadata,
            'options' => $this->options,
            'billable' => $this->billable,
            'payable' => $this->payable,
            'created_by' => $this->createdBy,
            'context' => $this->context,
        ];
    }
}
