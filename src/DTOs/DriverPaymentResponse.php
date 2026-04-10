<?php

namespace Coverterror\PaymentOS\DTOs;

class DriverPaymentResponse
{
    public function __construct(
        public readonly string $status,
        public readonly ?string $providerPaymentId = null,
        public readonly ?string $providerReference = null,
        public readonly ?string $redirectUrl = null,
        public readonly ?string $failureReason = null,
        public readonly array $rawRequest = [],
        public readonly array $rawResponse = [],
        public readonly array $metadata = [],
        public readonly array $options = [],
        public readonly array $paymentMethod = [],
    ) {}
}
