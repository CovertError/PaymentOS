<?php

namespace Coverterror\PaymentOS\DTOs;

class DriverVerificationResponse
{
    public function __construct(
        public readonly string $paymentStatus,
        public readonly string $transactionStatus,
        public readonly ?string $providerPaymentId = null,
        public readonly ?string $providerTransactionId = null,
        public readonly ?string $providerReference = null,
        public readonly ?string $failureReason = null,
        public readonly array $rawResponse = [],
        public readonly array $metadata = [],
        public readonly array $paymentMethod = [],
    ) {}
}
