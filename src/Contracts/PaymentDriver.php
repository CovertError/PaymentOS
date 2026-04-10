<?php

namespace Coverterror\PaymentOS\Contracts;

use Coverterror\PaymentOS\DTOs\DriverPaymentResponse;
use Coverterror\PaymentOS\DTOs\DriverTransactionResponse;
use Coverterror\PaymentOS\DTOs\DriverVerificationResponse;
use Coverterror\PaymentOS\DTOs\ParsedWebhook;
use Coverterror\PaymentOS\DTOs\PaymentData;
use Illuminate\Database\Eloquent\Model;

interface PaymentDriver
{
    public function createIntent(PaymentData $paymentData): DriverPaymentResponse;

    public function fetchPayment(string $providerPaymentId): DriverVerificationResponse;

    public function authorize(Model $payment, array $payload = []): DriverTransactionResponse;

    public function capture(Model $payment, ?int $amount = null, array $payload = []): DriverTransactionResponse;

    public function refund(Model $payment, ?int $amount = null, array $payload = []): DriverTransactionResponse;

    public function void(Model $payment, array $payload = []): DriverTransactionResponse;

    public function verify(Model $payment, array $payload = []): DriverVerificationResponse;

    public function parseWebhook(array $payload, array $headers = []): ParsedWebhook;

    public function validateWebhookSignature(array $payload, array $headers = []): bool;
}
