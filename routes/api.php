<?php

use Coverterror\PaymentOS\Http\Controllers\CancelPaymentController;
use Coverterror\PaymentOS\Http\Controllers\CapturePaymentController;
use Coverterror\PaymentOS\Http\Controllers\ConfirmPaymentController;
use Coverterror\PaymentOS\Http\Controllers\CreatePaymentController;
use Coverterror\PaymentOS\Http\Controllers\ListPaymentTransactionsController;
use Coverterror\PaymentOS\Http\Controllers\RefundPaymentController;
use Coverterror\PaymentOS\Http\Controllers\ShowPaymentController;
use Coverterror\PaymentOS\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::post('payments', CreatePaymentController::class)->name('paymentos.payments.store');
Route::get('payments/{payment}', ShowPaymentController::class)->name('paymentos.payments.show');
Route::post('payments/{payment}/confirm', ConfirmPaymentController::class)->name('paymentos.payments.confirm');
Route::post('payments/{payment}/capture', CapturePaymentController::class)->name('paymentos.payments.capture');
Route::post('payments/{payment}/refund', RefundPaymentController::class)->name('paymentos.payments.refund');
Route::post('payments/{payment}/cancel', CancelPaymentController::class)->name('paymentos.payments.cancel');
Route::get('payments/{payment}/transactions', ListPaymentTransactionsController::class)->name('paymentos.payments.transactions');
Route::post('webhooks/{provider}', WebhookController::class)->name('paymentos.webhooks.store');
