<?php

namespace Coverterror\PaymentOS\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PaymentAudit extends PaymentOSModel
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'context' => 'array',
        ];
    }

    protected function tableConfigKey(): string
    {
        return 'payment_audits';
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(config('paymentos.models.payment'), 'payment_id');
    }

    public function actor(): MorphTo
    {
        return $this->morphTo();
    }
}
