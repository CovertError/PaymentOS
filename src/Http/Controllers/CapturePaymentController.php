<?php

namespace Coverterror\PaymentOS\Http\Controllers;

use Coverterror\PaymentOS\Facades\PaymentOS;
use Coverterror\PaymentOS\Http\Requests\PaymentActionRequest;
use Coverterror\PaymentOS\Http\Resources\PaymentResource;
use Illuminate\Database\Eloquent\Model;

class CapturePaymentController
{
    public function __invoke(PaymentActionRequest $request, Model $payment): PaymentResource
    {
        $payment = PaymentOS::capture($payment, $request->validated()['amount'] ?? null, $request->payload());

        return new PaymentResource($payment->loadMissing(['transactions', 'paymentMethodSnapshot']));
    }
}
