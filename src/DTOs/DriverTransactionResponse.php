<?php

namespace Coverterror\PaymentOS\DTOs;

class DriverTransactionResponse
{
    public function __construct(
        public readonly string $paymentStatus,
        public readonly string $transactionStatus,
        public readonly ?string $providerPaymentId = null,
        public readonly ?string $providerTransactionId = null,
        public readonly ?string $providerEventId = null,
        public readonly ?string $providerReference = null,
        public readonly ?int $amount = null,
        public readonly ?string $currency = null,
        public readonly ?string $failureReason = null,
        public readonly array $rawRequest = [],
        public readonly array $rawResponse = [],
        public readonly array $metadata = [],
        public readonly array $paymentMethod = [],
    ) {}
}
