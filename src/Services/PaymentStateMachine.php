<?php

namespace Coverterror\PaymentOS\Services;

use Coverterror\PaymentOS\Concerns\ResolvesConfiguredModels;
use Coverterror\PaymentOS\Enums\PaymentStatus;
use Coverterror\PaymentOS\Events\PaymentAuthorized;
use Coverterror\PaymentOS\Events\PaymentCancelled;
use Coverterror\PaymentOS\Events\PaymentFailed;
use Coverterror\PaymentOS\Events\PaymentPaid;
use Coverterror\PaymentOS\Events\PaymentPending;
use Coverterror\PaymentOS\Events\PaymentRefunded;
use Coverterror\PaymentOS\Events\PaymentRequiresAction;
use Coverterror\PaymentOS\Exceptions\InvalidPaymentTransition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class PaymentStateMachine
{
    use ResolvesConfiguredModels;

    public function transition(Model $payment, PaymentStatus|string $status, array $context = []): Model
    {
        $from = $payment->status instanceof PaymentStatus
            ? $payment->status
            : PaymentStatus::from((string) $payment->status);
        $to = $status instanceof PaymentStatus ? $status : PaymentStatus::from($status);

        if ($from === $to) {
            return $payment->refresh();
        }

        $allowed = $this->allowedTransitions()[$from->value] ?? [];

        if (! in_array($to, $allowed, true)) {
            throw InvalidPaymentTransition::make($from, $to);
        }

        $payment->forceFill([
            'status' => $to,
            ...$this->timestampAttributes($to),
        ])->save();

        $this->recordAudit($payment, $from, $to, $context);
        $this->dispatchEvent($payment, $to);

        return $payment->refresh();
    }

    protected function allowedTransitions(): array
    {
        return [
            PaymentStatus::Pending->value => [
                PaymentStatus::RequiresAction,
                PaymentStatus::Authorized,
                PaymentStatus::Paid,
                PaymentStatus::Failed,
                PaymentStatus::Cancelled,
                PaymentStatus::Expired,
            ],
            PaymentStatus::RequiresAction->value => [
                PaymentStatus::Authorized,
                PaymentStatus::Paid,
                PaymentStatus::Failed,
                PaymentStatus::Cancelled,
                PaymentStatus::Expired,
            ],
            PaymentStatus::Authorized->value => [
                PaymentStatus::Paid,
                PaymentStatus::Cancelled,
                PaymentStatus::Failed,
            ],
            PaymentStatus::Paid->value => [
                PaymentStatus::PartiallyRefunded,
                PaymentStatus::Refunded,
                PaymentStatus::Cancelled,
            ],
            PaymentStatus::PartiallyRefunded->value => [
                PaymentStatus::PartiallyRefunded,
                PaymentStatus::Refunded,
            ],
        ];
    }

    protected function timestampAttributes(PaymentStatus $status): array
    {
        return match ($status) {
            PaymentStatus::Authorized => ['authorized_at' => now()],
            PaymentStatus::Paid => ['captured_at' => now(), 'paid_at' => now()],
            PaymentStatus::Failed => ['failed_at' => now()],
            PaymentStatus::Refunded, PaymentStatus::PartiallyRefunded => ['refunded_at' => now()],
            PaymentStatus::Cancelled => ['cancelled_at' => now()],
            default => [],
        };
    }

    protected function recordAudit(Model $payment, PaymentStatus $from, PaymentStatus $to, array $context): void
    {
        $model = $this->configuredModel('payment_audit');
        $actor = $context['actor'] ?? null;
        $auditContext = Arr::except($context, ['actor']);

        $model::query()->create([
            'payment_id' => $payment->getKey(),
            'action' => $context['action'] ?? 'status_transition',
            'from_status' => $from->value,
            'to_status' => $to->value,
            'actor_type' => $actor instanceof Model ? $actor::class : null,
            'actor_id' => $actor instanceof Model ? $actor->getKey() : null,
            'context' => $auditContext,
        ]);
    }

    protected function dispatchEvent(Model $payment, PaymentStatus $status): void
    {
        $event = match ($status) {
            PaymentStatus::Pending => new PaymentPending($payment),
            PaymentStatus::RequiresAction => new PaymentRequiresAction($payment),
            PaymentStatus::Authorized => new PaymentAuthorized($payment),
            PaymentStatus::Paid => new PaymentPaid($payment),
            PaymentStatus::Failed => new PaymentFailed($payment),
            PaymentStatus::Cancelled => new PaymentCancelled($payment),
            PaymentStatus::PartiallyRefunded, PaymentStatus::Refunded => new PaymentRefunded($payment),
            default => null,
        };

        if ($event !== null) {
            event($event);
        }
    }
}
