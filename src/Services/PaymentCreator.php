<?php

namespace Coverterror\PaymentOS\Services;

use Coverterror\PaymentOS\Concerns\ResolvesConfiguredModels;
use Coverterror\PaymentOS\DTOs\PaymentData;
use Coverterror\PaymentOS\Enums\PaymentStatus;
use Coverterror\PaymentOS\Enums\TransactionStatus;
use Coverterror\PaymentOS\Enums\TransactionType;
use Coverterror\PaymentOS\Events\PaymentCreated;
use Illuminate\Database\Eloquent\Model;

class PaymentCreator
{
    use ResolvesConfiguredModels;

    public function __construct(
        protected AmountNormalizer $amountNormalizer,
        protected CurrencyValidator $currencyValidator,
        protected ReferenceGenerator $referenceGenerator,
        protected PaymentProviderResolver $providerResolver,
        protected PaymentDriverManager $driverManager,
        protected PaymentResponseSynchronizer $responseSynchronizer,
        protected TransactionRecorder $transactionRecorder,
        protected IdempotencyManager $idempotencyManager,
    ) {}

    public function create(array|PaymentData $attributes): Model
    {
        $paymentData = $attributes instanceof PaymentData ? $attributes : PaymentData::from($attributes);
        $providerConfiguration = $this->providerResolver->resolve([
            'provider' => $paymentData->provider,
            'payment_data' => $paymentData,
            ...$paymentData->context,
        ]);

        $idempotencyKey = $paymentData->options['idempotency_key'] ?? $paymentData->context['idempotency_key'] ?? null;

        if (is_string($idempotencyKey) && $idempotencyKey !== '') {
            $record = $this->idempotencyManager->claim('create-payment', $idempotencyKey, $paymentData->toArray());

            if ($record->processed_at !== null && data_get($record->meta, 'payment_id')) {
                $paymentClass = $this->configuredModel('payment');

                return $paymentClass::query()->findOrFail(data_get($record->meta, 'payment_id'));
            }
        }

        $paymentClass = $this->configuredModel('payment');
        /** @var Model $payment */
        $payment = new $paymentClass;

        $options = $paymentData->options;
        $options['provider_configuration'] = $providerConfiguration->name;
        $options['provider_driver'] = $providerConfiguration->driver;

        $payment->forceFill([
            'reference' => $paymentData->reference ?? $this->referenceGenerator->generate(),
            'merchant_reference' => $paymentData->merchantReference,
            'amount' => $this->amountNormalizer->normalize($paymentData->amount),
            'currency' => $this->currencyValidator->validate($paymentData->currency),
            'status' => PaymentStatus::Pending,
            'provider' => $providerConfiguration->driver,
            'customer_name' => $paymentData->customerName,
            'customer_email' => $paymentData->customerEmail,
            'customer_phone' => $paymentData->customerPhone,
            'description' => $paymentData->description,
            'metadata' => $paymentData->metadata,
            'options' => $options,
            'redirect_url' => $paymentData->redirectUrl,
            'return_url' => $paymentData->returnUrl,
            'callback_url' => $paymentData->callbackUrl,
            ...$this->morphAttributes('billable', $paymentData->billable),
            ...$this->morphAttributes('payable', $paymentData->payable),
            ...$this->morphAttributes('created_by', $paymentData->createdBy),
        ])->save();

        event(new PaymentCreated($payment));

        $response = $this->driverManager->driver($providerConfiguration)->createIntent(
            new PaymentData(
                amount: (int) $payment->amount,
                currency: (string) $payment->currency,
                description: $payment->description,
                provider: $providerConfiguration->name,
                reference: (string) $payment->reference,
                merchantReference: $payment->merchant_reference,
                redirectUrl: $payment->redirect_url,
                returnUrl: $payment->return_url,
                callbackUrl: $payment->callback_url,
                customerName: $payment->customer_name,
                customerEmail: $payment->customer_email,
                customerPhone: $payment->customer_phone,
                metadata: $payment->metadata ?? [],
                options: $payment->options ?? [],
                billable: $paymentData->billable,
                payable: $paymentData->payable,
                createdBy: $paymentData->createdBy,
                context: $paymentData->context,
            )
        );

        $payment = $this->responseSynchronizer->syncCreation($payment, $response);

        $this->transactionRecorder->record(
            $payment,
            TransactionType::IntentCreated,
            $response->status === PaymentStatus::Failed->value
                ? TransactionStatus::Failed
                : ($response->status === PaymentStatus::RequiresAction->value
                    ? TransactionStatus::Pending
                    : TransactionStatus::Successful),
            [
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'provider' => $payment->provider,
                'raw_request' => $response->rawRequest,
                'raw_response' => $response->rawResponse,
                'failure_reason' => $response->failureReason,
            ],
        );

        if (isset($record)) {
            $this->idempotencyManager->complete($record, [
                'payment_id' => $payment->getKey(),
                'reference' => $payment->reference,
            ]);
        }

        return $payment->refresh();
    }

    protected function morphAttributes(string $column, mixed $value): array
    {
        if (! $value instanceof Model) {
            return [];
        }

        return [
            "{$column}_type" => $value::class,
            "{$column}_id" => $value->getKey(),
        ];
    }
}
