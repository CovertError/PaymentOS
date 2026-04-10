<?php

namespace Coverterror\PaymentOS\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

abstract class PaymentEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public Model $payment) {}
}
