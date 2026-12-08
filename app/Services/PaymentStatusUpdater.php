<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PaymentStatusUpdater
{
    public function apply(Payment $payment, string $providerStatus, array $payload): void
    {
        DB::transaction(function () use ($payment, $providerStatus, $payload) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $order = $payment->order()->lockForUpdate()->first();

            if (!$order) {
                return;
            }

            $providerModifiedAt = $this->parseDate($payload['modifiedDate'] ?? null);
            if (
                $providerModifiedAt && $payment->provider_modified_at &&
                $providerModifiedAt->lt($payment->provider_modified_at)
            ) {
                return;
            }

            $status = strtolower($providerStatus);
            $paymentChanges = [
                'provider_status' => $status,
                'callback_payload' => $payload,
                'provider_modified_at' => $providerModifiedAt ?? $payment->provider_modified_at,
            ];

            if (isset($payload['invoiceId'])) {
                $paymentChanges['external_payment_id'] = (string) $payload['invoiceId'];
            } elseif (isset($payload['payment_id'])) {
                $paymentChanges['external_payment_id'] = (string) $payload['payment_id'];
            }

            if (in_array($status, ['success', 'paid', 'sandbox', 'approved'], true)) {
                $paymentChanges['status'] = PaymentStatus::PAID;
                $paymentChanges['paid_at'] = $payment->paid_at ?? now();
                $paymentChanges['failure_reason'] = null;
                $payment->update($paymentChanges);

                if ($order->status !== OrderStatus::PAID) {
                    $order->update([
                        'status' => OrderStatus::PAID,
                        'paid_at' => $order->paid_at ?? now(),
                    ]);
                }

                return;
            }

            if (in_array($status, ['expired', 'cancelled', 'canceled'], true)) {
                if ($payment->status !== PaymentStatus::PAID) {
                    $paymentChanges['status'] = PaymentStatus::CANCELLED;
                    $payment->update($paymentChanges);
                }

                $hasNewerAttempt = Payment::query()
                    ->where('order_id', $order->id)
                    ->where('id', '>', $payment->id)
                    ->whereIn('status', [PaymentStatus::PENDING, PaymentStatus::PROCESSING])
                    ->exists();

                if (!$hasNewerAttempt && $order->status === OrderStatus::PENDING_PAYMENT) {
                    $order->update(['status' => OrderStatus::CANCELLED]);
                }

                return;
            }

            if (in_array($status, ['failure', 'failed', 'error', 'declined'], true)) {
                if (!in_array($payment->status, [PaymentStatus::PAID, PaymentStatus::CANCELLED], true)) {
                    $paymentChanges['status'] = PaymentStatus::FAILED;
                    $paymentChanges['failure_reason'] = $payload['err_description']
                        ?? $payload['failureDescription']
                        ?? $payload['message']
                        ?? null;
                    $payment->update($paymentChanges);
                }

                // A failed attempt can be retried while the order remains pending payment.
                return;
            }

            if (in_array($status, [
                'processing', 'inprocessing', 'pending', 'waitingauthcomplete',
                'wait_accept', 'wait_secure', '3ds_verify', 'cvv_verify', 'otp_verify',
            ], true)) {
                if (!in_array($payment->status, [PaymentStatus::PAID, PaymentStatus::CANCELLED], true)) {
                    $paymentChanges['status'] = PaymentStatus::PROCESSING;
                    $payment->update($paymentChanges);
                }

                return;
            }

            if (in_array($status, ['reversed', 'refunded', 'refunded/voided', 'voided'], true)) {
                $paymentChanges['status'] = PaymentStatus::REVERSED;
            }

            $payment->update($paymentChanges);
        });
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if (!$value) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
