<?php

namespace Coverterror\PaymentOS\Models;

use Coverterror\PaymentOS\Enums\TransactionStatus;
use Coverterror\PaymentOS\Enums\TransactionType;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends PaymentOSModel
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'raw_request' => 'array',
            'raw_response' => 'array',
            'processed_at' => 'datetime',
            'status' => TransactionStatus::class,
            'type' => TransactionType::class,
        ];
    }

    protected function tableConfigKey(): string
    {
        return 'transactions';
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(config('paymentos.models.payment'), 'payment_id');
    }
}
