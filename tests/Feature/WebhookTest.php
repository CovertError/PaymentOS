<?php

use Coverterror\PaymentOS\Models\PaymentTransaction;
use Coverterror\PaymentOS\PaymentOSManager;

it('processes webhook payloads once when the provider event is duplicated', function () {
    $payment = app(PaymentOSManager::class)->create([
        'amount' => 2500,
        'currency' => 'SAR',
    ]);

    $payload = [
        'event_name' => 'payment_paid',
        'payment_status' => 'paid',
        'provider_event_id' => 'evt_testing_1',
        'provider_payment_id' => $payment->provider_payment_id,
        'amount' => 2500,
        'currency' => 'SAR',
    ];

    $this->postJson('/api/webhooks/testing', $payload)
        ->assertAccepted()
        ->assertJsonPath('status', 'processed');

    $this->postJson('/api/webhooks/testing', $payload)
        ->assertAccepted()
        ->assertJsonPath('status', 'processed');

    expect(PaymentTransaction::query()->where('provider_event_id', 'evt_testing_1')->count())->toBe(1);
});
