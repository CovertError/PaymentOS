<?php

namespace Coverterror\PaymentOS\Services;

use Coverterror\PaymentOS\Exceptions\PaymentException;

class AmountNormalizer
{
    public function normalize(int|float|string $amount): int
    {
        if (! is_numeric($amount)) {
            throw new PaymentException('Payment amounts must be numeric.');
        }

        $normalized = (int) round((float) $amount);

        if ($normalized <= 0) {
            throw new PaymentException('Payment amounts must be greater than zero.');
        }

        return $normalized;
    }
}
