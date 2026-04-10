<?php

namespace Coverterror\PaymentOS\Http\Controllers;

use Coverterror\PaymentOS\Facades\PaymentOS;
use Coverterror\PaymentOS\Http\Requests\CreatePaymentRequest;
use Coverterror\PaymentOS\Http\Resources\PaymentResource;

class CreatePaymentController
{
    public function __invoke(CreatePaymentRequest $request): PaymentResource
    {
        $payment = PaymentOS::create($request->payload());

        return new PaymentResource($payment->loadMissing(['transactions', 'paymentMethodSnapshot']));
    }
}
