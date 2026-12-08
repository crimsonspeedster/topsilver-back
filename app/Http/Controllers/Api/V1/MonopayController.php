<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethods;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Services\MonobankPay;
use App\Services\PaymentStatusUpdater;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class MonopayController extends Controller
{
    public function callback(Request $request, PaymentStatusUpdater $statusUpdater)
    {
        $payload = $request->getContent();
        $signature = $request->header('x-sign');

        if (!$signature) {
            return response('Missing signature', 400);
        }

        // Keep webhook verification available if the method has been disabled
        // after the customer started paying.
        $paymentMethod = PaymentMethod::query()
            ->where('type', PaymentMethods::PLATA_BY_MONO)
            ->first();

        if (!$paymentMethod) {
            return response('Payment method not found', 404);
        }

        $monobankPay = new MonobankPay($paymentMethod);

        if (!$monobankPay->verifyWebhookSignature($payload, $signature)) {
            Log::warning('Monobank invalid signature', ['payload' => $payload]);
            return response('Invalid signature', 400);
        }

        try {
            $data = $monobankPay->decodePayload($payload);
        } catch (Throwable $exception) {
            Log::error('Monobank decode error: ' . $exception->getMessage());
            return response('Bad request', 400);
        }

        $reference = (string) ($data['reference'] ?? '');
        $status = (string) ($data['status'] ?? '');

        if ($reference === '' || $status === '') {
            return response('Bad request', 400);
        }

        $payment = Payment::query()
            ->where('provider', PaymentMethods::PLATA_BY_MONO->value)
            ->where('merchant_payment_id', $reference)
            ->first();

        if ($payment) {
            $statusUpdater->apply($payment, $status, $data);
            return response('OK', 200);
        }

        // Process a callback for an invoice created by the previous version,
        // where Monobank reference was the numeric order ID.
        if (ctype_digit($reference) && ($order = Order::find((int) $reference))) {
            $this->applyLegacyOrderStatus($order, $status);
        }

        return response('OK', 200);
    }

    private function applyLegacyOrderStatus(Order $order, string $providerStatus): void
    {
        $status = strtolower($providerStatus);

        if (in_array($status, ['success', 'paid'], true)) {
            $order->update(['status' => OrderStatus::PAID, 'paid_at' => $order->paid_at ?? now()]);
        } elseif (in_array($status, ['expired', 'cancelled', 'canceled'], true) && $order->status === OrderStatus::PENDING_PAYMENT) {
            $order->update(['status' => OrderStatus::CANCELLED]);
        }
    }
}
