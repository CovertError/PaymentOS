<?php

namespace Coverterror\PaymentOS\Http\Controllers;

use Coverterror\PaymentOS\Http\Requests\WebhookRequest;
use Coverterror\PaymentOS\Services\WebhookReceiver;
use Illuminate\Http\JsonResponse;

class WebhookController
{
    public function __construct(protected WebhookReceiver $receiver) {}

    public function __invoke(WebhookRequest $request, string $provider): JsonResponse
    {
        $webhookLog = $this->receiver->receive($provider, $request->all(), $request->headersArray());

        return response()->json([
            'status' => $webhookLog->processed ? 'processed' : 'received',
            'webhook_log_id' => $webhookLog->getKey(),
        ], 202);
    }
}
