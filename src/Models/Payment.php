<?php

namespace Coverterror\PaymentOS\Models;

use Coverterror\PaymentOS\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Payment extends PaymentOSModel
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'options' => 'array',
            'authorized_at' => 'datetime',
            'captured_at' => 'datetime',
            'failed_at' => 'datetime',
            'refunded_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'paid_at' => 'datetime',
            'status' => PaymentStatus::class,
        ];
    }

    protected function tableConfigKey(): string
    {
        return 'payments';
    }

    protected static function booted(): void
    {
        static::creating(function (self $payment): void {
            $payment->uuid ??= (string) str()->uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(config('paymentos.models.transaction'), 'payment_id');
    }

    public function paymentMethodSnapshot(): HasOne
    {
        return $this->hasOne(config('paymentos.models.payment_method_snapshot'), 'payment_id');
    }

    public function webhookLogs(): HasMany
    {
        return $this->hasMany(config('paymentos.models.webhook_log'), 'payment_id');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(config('paymentos.models.payment_audit'), 'payment_id');
    }

    public function billable(): MorphTo
    {
        return $this->morphTo();
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function createdBy(): MorphTo
    {
        return $this->morphTo();
    }
}
