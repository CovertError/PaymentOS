<?php

namespace Coverterror\PaymentOS\Events;

use Coverterror\PaymentOS\Models\WebhookLog;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WebhookReceived
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public WebhookLog $webhookLog) {}
}
