<?php

namespace Coverterror\PaymentOS\Enums;

enum TransactionType: string
{
    case IntentCreated = 'intent_created';
    case Authorization = 'authorization';
    case Capture = 'capture';
    case Sale = 'sale';
    case Refund = 'refund';
    case Void = 'void';
    case WebhookEvent = 'webhook_event';
    case Verification = 'verification';
}
