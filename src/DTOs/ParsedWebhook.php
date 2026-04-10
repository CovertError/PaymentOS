<?php

namespace Coverterror\PaymentOS\DTOs;

use Coverterror\PaymentOS\Enums\TransactionType;

class ParsedWebhook
{
    public function __construct(
        public readonly string $eventName,
        public readonly string $paymentStatus,
        public readonly string $transactionStatus,
        public readonly TransactionType $transactionType,
        public readonly ?string $providerEventId = null,
        public readonly ?string $providerPaymentId = null,
        public readonly ?string $providerTransactionId = null,
        public readonly ?int $amount = null,
        public readonly ?string $currency = null,
        public readonly ?string $failureReason = null,
        public readonly array $payload = [],
        public readonly array $headers = [],
        public readonly array $paymentMethod = [],
        public readonly array $metadata = [],
    ) {}
}
