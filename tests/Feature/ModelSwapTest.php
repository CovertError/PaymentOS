<?php

use Coverterror\PaymentOS\Facades\PaymentOS;
use Tests\Fixtures\Models\CustomPayment;

it('resolves the configured payment model so hosts can extend it', function () {
    config()->set('paymentos.models.payment', CustomPayment::class);

    $payment = PaymentOS::create([
        'amount' => 1500,
        'currency' => 'SAR',
    ]);

    expect($payment)->toBeInstanceOf(CustomPayment::class);
});
