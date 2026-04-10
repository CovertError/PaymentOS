<?php

namespace Coverterror\PaymentOS\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }

    public function headersArray(): array
    {
        return collect($this->headers->all())
            ->map(fn ($value) => is_array($value) && count($value) === 1 ? $value[0] : $value)
            ->all();
    }
}
