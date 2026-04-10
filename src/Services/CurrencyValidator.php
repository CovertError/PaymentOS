<?php

namespace Coverterror\PaymentOS\Services;

use Coverterror\PaymentOS\Exceptions\PaymentException;

class CurrencyValidator
{
    public function validate(string $currency): string
    {
        $normalized = strtoupper(trim($currency));

        if (! preg_match('/^[A-Z]{3}$/', $normalized)) {
            throw new PaymentException('Payment currency must be a valid ISO-4217 code.');
        }

        return $normalized;
    }
}
