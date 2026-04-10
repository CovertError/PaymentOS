<?php

use Coverterror\PaymentOS\Models\Payment;
use Coverterror\PaymentOS\PaymentOSManager;

it('creates, shows, and lists transactions through the mounted api routes', function () {
    $response = $this->postJson('/api/payments', [
        'amount' => 10000,
        'currency' => 'SAR',
        'description' => 'Order #1001',
        'customer' => [
            'name' => 'Omar Yassin',
            'email' => 'omar@example.com',
        ],
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.amount', 10000)
        ->assertJsonPath('data.currency', 'SAR')
        ->assertJsonPath('data.status', 'paid');

    $payment = Payment::query()->firstOrFail();

    $this->getJson("/api/payments/{$payment->uuid}")
        ->assertOk()
        ->assertJsonPath('data.reference', $payment->reference);

    $this->getJson("/api/payments/{$payment->uuid}/transactions")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.type', 'intent_created');
});

it('captures and refunds an authorized testing payment', function () {
    $payment = app(PaymentOSManager::class)->create([
        'amount' => 10000,
        'currency' => 'SAR',
        'options' => [
            'manual' => true,
        ],
    ]);

    expect($payment->status->value)->toBe('authorized');

    $this->postJson("/api/payments/{$payment->uuid}/capture")
        ->assertOk()
        ->assertJsonPath('data.status', 'paid');

    $this->postJson("/api/payments/{$payment->uuid}/refund", [
        'amount' => 5000,
    ])->assertOk()
        ->assertJsonPath('data.status', 'partially_refunded');
});
