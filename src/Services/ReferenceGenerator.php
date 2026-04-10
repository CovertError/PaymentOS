<?php

namespace Coverterror\PaymentOS\Services;

use Illuminate\Support\Str;

class ReferenceGenerator
{
    public function generate(): string
    {
        $prefix = strtoupper((string) config('paymentos.reference_prefix', 'PAY'));

        return sprintf('%s-%s-%s', $prefix, now()->format('Ymd'), Str::upper(Str::random(8)));
    }
}
