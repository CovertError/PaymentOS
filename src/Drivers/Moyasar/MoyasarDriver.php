<?php

namespace Coverterror\PaymentOS\Drivers\Moyasar;

use Coverterror\PaymentOS\Contracts\PaymentDriver;
use Coverterror\PaymentOS\Drivers\AbstractPaymentDriver;
use Coverterror\PaymentOS\DTOs\DriverPaymentResponse;
use Coverterror\PaymentOS\DTOs\DriverTransactionResponse;
use Coverterror\PaymentOS\DTOs\DriverVerificationResponse;
use Coverterror\PaymentOS\DTOs\ParsedWebhook;
use Coverterror\PaymentOS\DTOs\PaymentData;
use Coverterror\PaymentOS\Enums\PaymentStatus;
use Coverterror\PaymentOS\Enums\TransactionStatus;
use Coverterror\PaymentOS\Enums\TransactionType;
use Coverterror\PaymentOS\Exceptions\DriverConfigurationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

class MoyasarDriver extends AbstractPaymentDriver implements PaymentDriver
{
    public function createIntent(PaymentData $paymentData): DriverPaymentResponse
    {
        $source = $paymentData->options['source'] ?? null;

        if (! is_array($source) || $source === []) {
            throw new DriverConfigurationException('Moyasar payments require a `source` payload.');
        }

        $payload = array_filter([
            'given_id' => $paymentData->options['given_id']
                ?? $paymentData->options['idempotency_key']
                ?? null,
            'amount' => (int) $paymentData->amount,
            'currency' => strtoupper($paymentData->currency),
            'description' => $paymentData->description,
            'callback_url' => $paymentData->callbackUrl ?? $paymentData->returnUrl,
            'metadata' => $paymentData->metadata,
            'manual' => $paymentData->options['manual'] ?? null,
            'save_card' => $paymentData->options['save_card'] ?? null,
            'source' => $source,
        ], static fn ($value) => $value !== null);

        try {
            $response = $this->jsonHttpClient()
                ->post('/payments', $payload)
                ->throw()
                ->json();
        } catch (Throwable $exception) {
            return new DriverPaymentResponse(
                status: PaymentStatus::Failed->value,
                failureReason: data_get($this->exceptionResponse($exception), 'message', $exception->getMessage()),
                rawRequest: $payload,
                rawResponse: $this->exceptionResponse($exception),
            );
        }

        return new DriverPaymentResponse(
            status: $this->mapStatus(data_get($response, 'status'), $response),
            providerPaymentId: data_get($response, 'id'),
            providerReference: data_get($response, 'source.reference_number'),
            redirectUrl: data_get($response, 'source.transaction_url'),
            failureReason: data_get($response, 'source.message'),
            rawRequest: $payload,
            rawResponse: $response,
            metadata: [
                'provider_status' => data_get($response, 'status'),
            ],
            options: [
                'source_type' => data_get($response, 'source.type'),
            ],
            paymentMethod: $this->extractPaymentMethod(data_get($response, 'source', [])),
        );
    }

    public function fetchPayment(string $providerPaymentId): DriverVerificationResponse
    {
        try {
            $response = $this->jsonHttpClient()
                ->get("/payments/{$providerPaymentId}")
                ->throw()
                ->json();
        } catch (Throwable $exception) {
            return new DriverVerificationResponse(
                paymentStatus: PaymentStatus::Failed->value,
                transactionStatus: TransactionStatus::Failed->value,
                providerPaymentId: $providerPaymentId,
                failureReason: data_get($this->exceptionResponse($exception), 'message', $exception->getMessage()),
                rawResponse: $this->exceptionResponse($exception),
            );
        }

        $paymentStatus = $this->mapStatus(data_get($response, 'status'), $response);

        return new DriverVerificationResponse(
            paymentStatus: $paymentStatus,
            transactionStatus: $this->mapTransactionStatus($paymentStatus),
            providerPaymentId: data_get($response, 'id'),
            providerTransactionId: data_get($response, 'source.id'),
            providerReference: data_get($response, 'source.reference_number'),
            failureReason: data_get($response, 'source.message'),
            rawResponse: $response,
            metadata: [
                'provider_status' => data_get($response, 'status'),
            ],
            paymentMethod: $this->extractPaymentMethod(data_get($response, 'source', [])),
        );
    }

    public function authorize(Model $payment, array $payload = []): DriverTransactionResponse
    {
        $verification = $this->fetchPayment((string) $payment->provider_payment_id);

        return new DriverTransactionResponse(
            paymentStatus: $verification->paymentStatus,
            transactionStatus: $verification->transactionStatus,
            providerPaymentId: $verification->providerPaymentId,
            providerTransactionId: $verification->providerTransactionId,
            providerReference: $verification->providerReference,
            amount: (int) $payment->amount,
            currency: (string) $payment->currency,
            failureReason: $verification->failureReason,
            rawRequest: $payload,
            rawResponse: $verification->rawResponse,
            metadata: $verification->metadata,
            paymentMethod: $verification->paymentMethod,
        );
    }

    public function capture(Model $payment, ?int $amount = null, array $payload = []): DriverTransactionResponse
    {
        return $this->mutatePayment('/capture', $payment, $amount, $payload);
    }

    public function refund(Model $payment, ?int $amount = null, array $payload = []): DriverTransactionResponse
    {
        return $this->mutatePayment('/refund', $payment, $amount, $payload);
    }

    public function void(Model $payment, array $payload = []): DriverTransactionResponse
    {
        return $this->mutatePayment('/void', $payment, null, $payload);
    }

    public function verify(Model $payment, array $payload = []): DriverVerificationResponse
    {
        return $this->fetchPayment((string) $payment->provider_payment_id);
    }

    public function parseWebhook(array $payload, array $headers = []): ParsedWebhook
    {
        $data = $payload['data'] ?? [];
        $eventName = (string) ($payload['type'] ?? 'payment_paid');
        $paymentStatus = $this->mapStatus(data_get($data, 'status'), $data);

        return new ParsedWebhook(
            eventName: $eventName,
            paymentStatus: $paymentStatus,
            transactionStatus: $this->mapTransactionStatus($paymentStatus),
            transactionType: $this->mapTransactionType($eventName),
            providerEventId: (string) ($payload['id'] ?? Str::uuid()),
            providerPaymentId: data_get($data, 'id'),
            providerTransactionId: data_get($data, 'source.id'),
            amount: data_get($data, 'amount'),
            currency: data_get($data, 'currency'),
            failureReason: data_get($data, 'source.message'),
            payload: $payload,
            headers: $headers,
            paymentMethod: $this->extractPaymentMethod(data_get($data, 'source', [])),
            metadata: [
                'provider_status' => data_get($data, 'status'),
            ],
        );
    }

    public function validateWebhookSignature(array $payload, array $headers = []): bool
    {
        $secret = $this->config('webhook_secret');

        if (! is_string($secret) || $secret === '') {
            return true;
        }

        $provided = $payload['secret_token'] ?? $this->header($headers, 'x-moyasar-secret-token');

        return is_string($provided) && hash_equals($secret, $provided);
    }

    protected function mutatePayment(string $action, Model $payment, ?int $amount, array $payload): DriverTransactionResponse
    {
        $requestPayload = array_filter([
            'amount' => $amount,
        ], static fn ($value) => $value !== null);

        try {
            $response = $this->jsonHttpClient()
                ->post("/payments/{$payment->provider_payment_id}{$action}", $requestPayload)
                ->throw()
                ->json();
        } catch (Throwable $exception) {
            return new DriverTransactionResponse(
                paymentStatus: PaymentStatus::Failed->value,
                transactionStatus: TransactionStatus::Failed->value,
                providerPaymentId: (string) $payment->provider_payment_id,
                amount: $amount ?? (int) $payment->amount,
                currency: (string) $payment->currency,
                failureReason: data_get($this->exceptionResponse($exception), 'message', $exception->getMessage()),
                rawRequest: $requestPayload + $payload,
                rawResponse: $this->exceptionResponse($exception),
            );
        }

        $paymentStatus = $this->mapStatus(data_get($response, 'status'), $response);

        return new DriverTransactionResponse(
            paymentStatus: $paymentStatus,
            transactionStatus: $this->mapTransactionStatus($paymentStatus),
            providerPaymentId: data_get($response, 'id'),
            providerTransactionId: data_get($response, 'source.id'),
            providerReference: data_get($response, 'source.reference_number'),
            amount: data_get($response, 'captured') ?: data_get($response, 'refunded') ?: $amount ?: (int) $payment->amount,
            currency: data_get($response, 'currency', $payment->currency),
            failureReason: data_get($response, 'source.message'),
            rawRequest: $requestPayload + $payload,
            rawResponse: $response,
            metadata: [
                'provider_status' => data_get($response, 'status'),
            ],
            paymentMethod: $this->extractPaymentMethod(data_get($response, 'source', [])),
        );
    }

    protected function mapStatus(?string $status, array $response = []): string
    {
        return match ($status) {
            'initiated' => PaymentStatus::RequiresAction->value,
            'paid', 'captured' => PaymentStatus::Paid->value,
            'authorized' => PaymentStatus::Authorized->value,
            'failed' => PaymentStatus::Failed->value,
            'refunded' => $this->refundedStatus($response),
            'voided' => PaymentStatus::Cancelled->value,
            'verified' => PaymentStatus::Pending->value,
            default => PaymentStatus::Pending->value,
        };
    }

    protected function refundedStatus(array $response): string
    {
        $amount = (int) data_get($response, 'amount', 0);
        $refunded = (int) (data_get($response, 'refunded') ?? data_get($response, 'amount_refunded') ?? $amount);

        return $refunded > 0 && $refunded < $amount
            ? PaymentStatus::PartiallyRefunded->value
            : PaymentStatus::Refunded->value;
    }

    protected function mapTransactionStatus(string $paymentStatus): string
    {
        return match ($paymentStatus) {
            PaymentStatus::Pending->value, PaymentStatus::RequiresAction->value => TransactionStatus::Pending->value,
            PaymentStatus::Failed->value => TransactionStatus::Failed->value,
            default => TransactionStatus::Successful->value,
        };
    }

    protected function mapTransactionType(string $eventName): TransactionType
    {
        return match ($eventName) {
            'payment_authorized' => TransactionType::Authorization,
            'payment_captured' => TransactionType::Capture,
            'payment_refunded' => TransactionType::Refund,
            'payment_voided' => TransactionType::Void,
            'payment_verified' => TransactionType::Verification,
            default => TransactionType::WebhookEvent,
        };
    }

    protected function extractPaymentMethod(array $source): array
    {
        $number = (string) ($source['number'] ?? '');
        $lastFour = data_get($source, 'last_four')
            ?? ($number !== '' ? substr(preg_replace('/\D+/', '', $number), -4) : null);

        return array_filter([
            'provider_method_type' => data_get($source, 'type'),
            'brand' => data_get($source, 'company'),
            'last_four' => $lastFour,
            'expiry_month' => data_get($source, 'month'),
            'expiry_year' => data_get($source, 'year'),
            'token_reference' => data_get($source, 'token'),
            'fingerprint' => data_get($source, 'fingerprint'),
        ], static fn ($value) => $value !== null && $value !== '');
    }
}
