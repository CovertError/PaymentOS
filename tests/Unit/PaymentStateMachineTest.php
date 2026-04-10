<?php

use Coverterror\PaymentOS\Enums\PaymentStatus;
use Coverterror\PaymentOS\Exceptions\InvalidPaymentTransition;
use Coverterror\PaymentOS\Facades\PaymentOS;
use Coverterror\PaymentOS\Services\PaymentStateMachine;

it('rejects invalid payment transitions', function () {
    $payment = PaymentOS::create([
        'amount' => 999,
        'currency' => 'SAR',
    ]);

    app(PaymentStateMachine::class)->transition($payment, PaymentStatus::Authorized);
})->throws(InvalidPaymentTransition::class);

it('records valid transitions with timestamps', function () {
    $payment = PaymentOS::create([
        'amount' => 2000,
        'currency' => 'SAR',
        'options' => ['manual' => true],
    ]);

    $payment = app(PaymentStateMachine::class)->transition($payment, PaymentStatus::Paid, [
        'action' => 'manual_capture',
    ]);

    expect($payment->status->value)->toBe('paid');
    expect($payment->paid_at)->not->toBeNull();
});
