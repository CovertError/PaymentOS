<?php

namespace Coverterror\PaymentOS\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1'],
            'currency' => ['required', 'string', 'size:3'],
            'provider' => ['nullable', 'string', 'max:100'],
            'reference' => ['nullable', 'string', 'max:100'],
            'merchant_reference' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'redirect_url' => ['nullable', 'url'],
            'return_url' => ['nullable', 'url'],
            'callback_url' => ['nullable', 'url'],
            'customer' => ['nullable', 'array'],
            'customer.name' => ['nullable', 'string', 'max:255'],
            'customer.email' => ['nullable', 'email'],
            'customer.phone' => ['nullable', 'string', 'max:50'],
            'metadata' => ['nullable', 'array'],
            'options' => ['nullable', 'array'],
        ];
    }

    public function payload(): array
    {
        $payload = $this->validated();
        $idempotencyKey = $this->header(config('paymentos.idempotency.header', 'Idempotency-Key'));

        if (is_string($idempotencyKey) && $idempotencyKey !== '') {
            $payload['options'] = array_merge($payload['options'] ?? [], [
                'idempotency_key' => $idempotencyKey,
            ]);
        }

        return $payload;
    }
}
