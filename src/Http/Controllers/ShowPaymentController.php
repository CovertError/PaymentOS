<?php

namespace Coverterror\PaymentOS\Http\Controllers;

use Coverterror\PaymentOS\Http\Resources\PaymentResource;
use Illuminate\Database\Eloquent\Model;

class ShowPaymentController
{
    public function __invoke(Model $payment): PaymentResource
    {
        return new PaymentResource($payment->loadMissing(['transactions', 'paymentMethodSnapshot']));
    }
}
