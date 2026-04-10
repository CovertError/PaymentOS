<?php

namespace Coverterror\PaymentOS;

use Coverterror\PaymentOS\Concerns\ResolvesConfiguredModels;
use Coverterror\PaymentOS\DTOs\PaymentData;
use Coverterror\PaymentOS\Exceptions\PaymentNotFound;
use Coverterror\PaymentOS\Services\PaymentCanceller;
use Coverterror\PaymentOS\Services\PaymentCapturer;
use Coverterror\PaymentOS\Services\PaymentCreator;
use Coverterror\PaymentOS\Services\PaymentProviderResolver;
use Coverterror\PaymentOS\Services\PaymentRefunder;
use Coverterror\PaymentOS\Services\PaymentVerifier;
use Coverterror\PaymentOS\Support\RouteRegistrar;
use Illuminate\Database\Eloquent\Model;

class PaymentOSManager
{
    use ResolvesConfiguredModels;

    public function __construct(
        protected PaymentCreator $creator,
        protected PaymentVerifier $verifier,
        protected PaymentCapturer $capturer,
        protected PaymentRefunder $refunder,
        protected PaymentCanceller $canceller,
        protected PaymentProviderResolver $providerResolver,
        protected RouteRegistrar $routeRegistrar,
    ) {}

    public function create(array|PaymentData $attributes): Model
    {
        return $this->creator->create($attributes);
    }

    public function find(Model|string|int $payment): ?Model
    {
        if ($payment instanceof Model) {
            return $payment;
        }

        $model = $this->configuredModel('payment');
        $query = $model::query();

        if (is_numeric($payment)) {
            return $query->find($payment);
        }

        return $query
            ->where('uuid', $payment)
            ->orWhere('reference', $payment)
            ->first();
    }

    public function verify(Model|string|int $payment, array $payload = []): Model
    {
        return $this->verifier->verify($this->resolvePayment($payment), $payload);
    }

    public function authorize(Model|string|int $payment, array $payload = []): Model
    {
        return $this->verifier->authorize($this->resolvePayment($payment), $payload);
    }

    public function capture(Model|string|int $payment, ?int $amount = null, array $payload = []): Model
    {
        return $this->capturer->capture($this->resolvePayment($payment), $amount, $payload);
    }

    public function refund(Model|string|int $payment, ?int $amount = null, array $payload = []): Model
    {
        return $this->refunder->refund($this->resolvePayment($payment), $amount, $payload);
    }

    public function cancel(Model|string|int $payment, array $payload = []): Model
    {
        return $this->canceller->cancel($this->resolvePayment($payment), $payload);
    }

    public function routes(array $attributes = []): void
    {
        $this->routeRegistrar->register($attributes);
    }

    protected function resolvePayment(Model|string|int $payment): Model
    {
        $resolved = $this->find($payment);

        if ($resolved instanceof Model) {
            return $resolved;
        }

        throw new PaymentNotFound('Unable to locate the requested payment.');
    }
}
