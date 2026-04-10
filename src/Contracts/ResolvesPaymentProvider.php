<?php

namespace Coverterror\PaymentOS\Contracts;

interface ResolvesPaymentProvider
{
    public function resolve(array $context = []): mixed;
}
