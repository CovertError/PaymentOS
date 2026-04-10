<?php

namespace Coverterror\PaymentOS\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentMethodSnapshot extends PaymentOSModel
{
    protected $guarded = [];

    protected function tableConfigKey(): string
    {
        return 'payment_method_snapshots';
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(config('paymentos.models.payment'), 'payment_id');
    }
}
