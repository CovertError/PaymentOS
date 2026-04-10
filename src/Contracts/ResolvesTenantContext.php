<?php

namespace Coverterror\PaymentOS\Contracts;

interface ResolvesTenantContext
{
    public function resolve(array $context = []): mixed;
}
