<?php

use Coverterror\PaymentOS\Facades\PaymentOS;
use Coverterror\PaymentOS\Models\PaymentProviderConfiguration;
use Illuminate\Support\Facades\Http;

it('creates a payment through the moyasar driver using stored provider configuration', function () {
    PaymentProviderConfiguration::query()->create([
        'name' => 'moyasar-main',
        'driver' => 'moyasar',
        'display_name' => 'Moyasar Main',
        'environment' => 'test',
        'is_active' => true,
        'config' => [
            'secret_key' => 'sk_test_123',
            'webhook_secret' => 'whsec_123',
        ],
        'priority' => 1,
    ]);

    Http::fake([
        'https://api.moyasar.com/v1/payments' => Http::response([
            'id' => 'pay_moyasar_1',
            'status' => 'initiated',
            'amount' => 5000,
            'currency' => 'SAR',
            'source' => [
                'type' => 'creditcard',
                'company' => 'visa',
                'number' => '411111******1111',
                'transaction_url' => 'https://moyasar.test/pay/pay_moyasar_1',
                'reference_number' => 'MOY-REF-1',
            ],
        ], 201),
    ]);

    $payment = PaymentOS::create([
        'amount' => 5000,
        'currency' => 'SAR',
        'provider' => 'moyasar-main',
        'options' => [
            'source' => [
                'type' => 'token',
                'token' => 'src_token_123',
            ],
        ],
    ]);

    expect($payment->provider)->toBe('moyasar');
    expect($payment->provider_payment_id)->toBe('pay_moyasar_1');
    expect($payment->status->value)->toBe('requires_action');
    expect($payment->redirect_url)->toBe('https://moyasar.test/pay/pay_moyasar_1');
});
