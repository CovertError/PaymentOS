<?php

use Coverterror\PaymentOS\Drivers\Moyasar\MoyasarDriver;
use Coverterror\PaymentOS\Drivers\TestingDriver;
use Coverterror\PaymentOS\Models\IdempotencyKey;
use Coverterror\PaymentOS\Models\Payment;
use Coverterror\PaymentOS\Models\PaymentAudit;
use Coverterror\PaymentOS\Models\PaymentMethodSnapshot;
use Coverterror\PaymentOS\Models\PaymentProviderConfiguration;
use Coverterror\PaymentOS\Models\PaymentTransaction;
use Coverterror\PaymentOS\Models\WebhookLog;

return [
    'default_provider' => env('PAYMENTOS_DEFAULT_PROVIDER', 'testing'),
    'default_currency' => env('PAYMENTOS_DEFAULT_CURRENCY', 'SAR'),
    'provider_resolver' => null,
    'tenant_resolver' => null,
    'reference_prefix' => env('PAYMENTOS_REFERENCE_PREFIX', 'PAY'),
    'models' => [
        'payment' => Payment::class,
        'transaction' => PaymentTransaction::class,
        'payment_method_snapshot' => PaymentMethodSnapshot::class,
        'provider_configuration' => PaymentProviderConfiguration::class,
        'webhook_log' => WebhookLog::class,
        'idempotency_key' => IdempotencyKey::class,
        'payment_audit' => PaymentAudit::class,
    ],
    'table_names' => [
        'payments' => 'payments',
        'transactions' => 'payment_transactions',
        'payment_method_snapshots' => 'payment_method_snapshots',
        'provider_configurations' => 'payment_provider_configurations',
        'webhook_logs' => 'payment_webhook_logs',
        'idempotency_keys' => 'payment_idempotency_keys',
        'payment_audits' => 'payment_audits',
    ],
    'drivers' => [
        'testing' => [
            'class' => TestingDriver::class,
            'name' => 'Testing Driver',
        ],
        'moyasar' => [
            'class' => MoyasarDriver::class,
            'name' => 'Moyasar',
            'base_url' => env('MOYASAR_BASE_URL', 'https://api.moyasar.com/v1'),
            'secret_key' => env('MOYASAR_SECRET_KEY'),
            'publishable_key' => env('MOYASAR_PUBLISHABLE_KEY'),
            'webhook_secret' => env('MOYASAR_WEBHOOK_SECRET'),
            'timeout' => 15,
        ],
    ],
    'webhook_signing' => [
        'strict' => true,
    ],
    'idempotency' => [
        'header' => 'Idempotency-Key',
        'ttl_minutes' => 60 * 24,
    ],
    'logging' => [
        'store_headers' => true,
        'store_raw_payloads' => true,
    ],
    'retry_policy' => [
        'webhook_attempts' => 6,
    ],
];
