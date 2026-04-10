<?php

namespace Coverterror\PaymentOS\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebhookLog extends PaymentOSModel
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'headers' => 'array',
            'payload' => 'array',
            'processed' => 'boolean',
            'signature_valid' => 'boolean',
            'processed_at' => 'datetime',
        ];
    }

    protected function tableConfigKey(): string
    {
        return 'webhook_logs';
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(config('paymentos.models.payment'), 'payment_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(config('paymentos.models.transaction'), 'transaction_id');
    }
}
