<?php

namespace Coverterror\PaymentOS\Services;

use Coverterror\PaymentOS\Concerns\ResolvesConfiguredModels;
use Coverterror\PaymentOS\Exceptions\IdempotencyConflict;
use Illuminate\Database\Eloquent\Model;

class IdempotencyManager
{
    use ResolvesConfiguredModels;

    public function claim(string $action, string $key, array $payload = []): Model
    {
        $fingerprint = sha1(json_encode($payload));
        $model = $this->configuredModel('idempotency_key');

        /** @var Model $record */
        $record = $model::query()->firstOrNew([
            'action' => $action,
            'key' => $key,
        ]);

        if ($record->exists) {
            if ($record->request_fingerprint !== $fingerprint) {
                throw new IdempotencyConflict("The idempotency key [{$key}] has already been used for a different request.");
            }

            return $record;
        }

        $record->forceFill([
            'request_fingerprint' => $fingerprint,
            'expires_at' => now()->addMinutes((int) config('paymentos.idempotency.ttl_minutes', 1440)),
        ])->save();

        return $record;
    }

    public function complete(Model $record, array $meta = []): void
    {
        $record->forceFill([
            'response_fingerprint' => sha1(json_encode($meta)),
            'meta' => $meta,
            'processed_at' => now(),
        ])->save();
    }
}
