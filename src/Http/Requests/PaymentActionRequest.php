<?php

namespace Coverterror\PaymentOS\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['nullable', 'integer', 'min:1'],
            'payload' => ['nullable', 'array'],
        ];
    }

    public function payload(): array
    {
        $payload = $this->validated()['payload'] ?? [];
        $idempotencyKey = $this->header(config('paymentos.idempotency.header', 'Idempotency-Key'));

        if (is_string($idempotencyKey) && $idempotencyKey !== '') {
            $payload['idempotency_key'] = $idempotencyKey;
        }

        return $payload;
    }
}
