<?php

namespace Coverterror\PaymentOS\Models;

class IdempotencyKey extends PaymentOSModel
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'processed_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    protected function tableConfigKey(): string
    {
        return 'idempotency_keys';
    }
}
