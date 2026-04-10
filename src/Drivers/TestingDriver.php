<?php

namespace Coverterror\PaymentOS\Drivers;

use Coverterror\PaymentOS\Contracts\PaymentDriver;
use Coverterror\PaymentOS\DTOs\DriverPaymentResponse;
use Coverterror\PaymentOS\DTOs\DriverTransactionResponse;
use Coverterror\PaymentOS\DTOs\DriverVerificationResponse;
use Coverterror\PaymentOS\DTOs\ParsedWebhook;
use Coverterror\PaymentOS\DTOs\PaymentData;
use Coverterror\PaymentOS\Enums\PaymentStatus;
use Coverterror\PaymentOS\Enums\TransactionStatus;
use Coverterror\PaymentOS\Enums\TransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TestingDriver extends AbstractPaymentDriver implements PaymentDriver
{
    public function createIntent(PaymentData $paymentData): DriverPaymentResponse
    {
        $status = $this->testingStatus($paymentData->options);
        $providerPaymentId = $paymentData->options['provider_payment_id'] ?? 'test_'.Str::uuid();
        $redirectUrl = $status === PaymentStatus::RequiresAction->value
            ? $paymentData->redirectUrl ?? "https://testing.paymentos.local/challenge/{$providerPaymentId}"
            : null;

        return new DriverPaymentResponse(
            status: $status,
            providerPaymentId: $providerPaymentId,
            providerReference: 'REF-'.Str::upper(Str::random(10)),
            redirectUrl: $redirectUrl,
            failureReason: $status === PaymentStatus::Failed->value ? 'Testing driver simulated a failure.' : null,
            rawRequest: $paymentData->toArray(),
            rawResponse: [
                'id' => $providerPaymentId,
                'status' => $status,
                'transaction_url' => $redirectUrl,
            ],
            metadata: [
                'driver' => 'testing',
            ],
            paymentMethod: $this->paymentMethod($paymentData->options),
        );
    }

    public function fetchPayment(string $providerPaymentId): DriverVerificationResponse
    {
        return new DriverVerificationResponse(
            paymentStatus: str_contains($providerPaymentId, 'authorized')
                ? PaymentStatus::Authorized->value
                : PaymentStatus::Paid->value,
            transactionStatus: TransactionStatus::Successful->value,
            providerPaymentId: $providerPaymentId,
            providerTransactionId: 'txn_'.$providerPaymentId,
            providerReference: 'REF-'.$providerPaymentId,
            rawResponse: [
                'id' => $providerPaymentId,
            ],
            paymentMethod: $this->paymentMethod(),
        );
    }

    public function authorize(Model $payment, array $payload = []): DriverTransactionResponse
    {
        return new DriverTransactionResponse(
            paymentStatus: PaymentStatus::Authorized->value,
            transactionStatus: TransactionStatus::Successful->value,
            providerPaymentId: (string) $payment->provider_payment_id,
            providerTransactionId: 'auth_'.Str::uuid(),
            providerReference: (string) ($payment->provider_reference ?? 'AUTH-REF'),
            amount: (int) $payment->amount,
            currency: (string) $payment->currency,
            rawRequest: $payload,
            rawResponse: ['status' => 'authorized'],
            paymentMethod: $this->paymentMethod($payload),
        );
    }

    public function capture(Model $payment, ?int $amount = null, array $payload = []): DriverTransactionResponse
    {
        return new DriverTransactionResponse(
            paymentStatus: PaymentStatus::Paid->value,
            transactionStatus: TransactionStatus::Successful->value,
            providerPaymentId: (string) $payment->provider_payment_id,
            providerTransactionId: 'cap_'.Str::uuid(),
            providerReference: (string) ($payment->provider_reference ?? 'CAP-REF'),
            amount: $amount ?? (int) $payment->amount,
            currency: (string) $payment->currency,
            rawRequest: $payload,
            rawResponse: ['status' => 'paid'],
        );
    }

    public function refund(Model $payment, ?int $amount = null, array $payload = []): DriverTransactionResponse
    {
        $refundAmount = $amount ?? (int) $payment->amount;
        $status = $refundAmount < (int) $payment->amount
            ? PaymentStatus::PartiallyRefunded->value
            : PaymentStatus::Refunded->value;

        return new DriverTransactionResponse(
            paymentStatus: $status,
            transactionStatus: TransactionStatus::Successful->value,
            providerPaymentId: (string) $payment->provider_payment_id,
            providerTransactionId: 'ref_'.Str::uuid(),
            providerReference: (string) ($payment->provider_reference ?? 'REF-REF'),
            amount: $refundAmount,
            currency: (string) $payment->currency,
            rawRequest: $payload,
            rawResponse: ['status' => $status],
        );
    }

    public function void(Model $payment, array $payload = []): DriverTransactionResponse
    {
        return new DriverTransactionResponse(
            paymentStatus: PaymentStatus::Cancelled->value,
            transactionStatus: TransactionStatus::Successful->value,
            providerPaymentId: (string) $payment->provider_payment_id,
            providerTransactionId: 'void_'.Str::uuid(),
            providerReference: (string) ($payment->provider_reference ?? 'VOID-REF'),
            amount: (int) $payment->amount,
            currency: (string) $payment->currency,
            rawRequest: $payload,
            rawResponse: ['status' => 'cancelled'],
        );
    }

    public function verify(Model $payment, array $payload = []): DriverVerificationResponse
    {
        return new DriverVerificationResponse(
            paymentStatus: $payment->status->value,
            transactionStatus: in_array($payment->status->value, [
                PaymentStatus::Pending->value,
                PaymentStatus::RequiresAction->value,
            ], true)
                ? TransactionStatus::Pending->value
                : TransactionStatus::Successful->value,
            providerPaymentId: (string) $payment->provider_payment_id,
            providerTransactionId: 'ver_'.Str::uuid(),
            providerReference: (string) ($payment->provider_reference ?? 'VER-REF'),
            rawResponse: $payload,
            paymentMethod: $this->paymentMethod($payload),
        );
    }

    public function parseWebhook(array $payload, array $headers = []): ParsedWebhook
    {
        $status = $payload['payment_status'] ?? PaymentStatus::Paid->value;

        return new ParsedWebhook(
            eventName: $payload['event_name'] ?? 'payment_paid',
            paymentStatus: $status,
            transactionStatus: $status === PaymentStatus::Failed->value
                ? TransactionStatus::Failed->value
                : TransactionStatus::Successful->value,
            transactionType: match ($payload['event_name'] ?? null) {
                'payment_authorized' => TransactionType::Authorization,
                'payment_refunded' => TransactionType::Refund,
                'payment_voided' => TransactionType::Void,
                default => TransactionType::WebhookEvent,
            },
            providerEventId: $payload['provider_event_id'] ?? 'evt_'.Str::uuid(),
            providerPaymentId: $payload['provider_payment_id'] ?? null,
            providerTransactionId: $payload['provider_transaction_id'] ?? null,
            amount: $payload['amount'] ?? null,
            currency: $payload['currency'] ?? null,
            failureReason: $payload['failure_reason'] ?? null,
            payload: $payload,
            headers: $headers,
            paymentMethod: $this->paymentMethod($payload),
        );
    }

    public function validateWebhookSignature(array $payload, array $headers = []): bool
    {
        $secret = $this->config('webhook_secret');

        if (! $secret) {
            return true;
        }

        $provided = $payload['secret'] ?? $this->header($headers, 'x-paymentos-signature');

        return is_string($provided) && hash_equals($secret, $provided);
    }

    protected function testingStatus(array $options): string
    {
        if ($simulate = $options['simulate_status'] ?? null) {
            return (string) $simulate;
        }

        if (($options['manual'] ?? false) === true) {
            return PaymentStatus::Authorized->value;
        }

        return PaymentStatus::Paid->value;
    }

    protected function paymentMethod(array $options = []): array
    {
        $method = $options['payment_method'] ?? [];

        return array_filter([
            'provider_method_type' => $method['provider_method_type'] ?? 'card',
            'brand' => $method['brand'] ?? 'visa',
            'last_four' => $method['last_four'] ?? '4242',
            'expiry_month' => $method['expiry_month'] ?? 12,
            'expiry_year' => $method['expiry_year'] ?? 2030,
            'token_reference' => $method['token_reference'] ?? 'tok_'.Str::lower(Str::random(12)),
            'fingerprint' => $method['fingerprint'] ?? 'fp_'.Str::lower(Str::random(12)),
        ], static fn ($value) => $value !== null);
    }
}
