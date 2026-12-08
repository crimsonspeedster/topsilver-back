<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethods;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Services\LiqPayService;
use App\Services\PaymentStatusUpdater;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class LiqPayController extends Controller
{
    public function callback(Request $request, PaymentStatusUpdater $statusUpdater)
    {
        $validated = $request->validate([
            'data' => ['required', 'string'],
            'signature' => ['required', 'string'],
        ]);

        $paymentMethod = PaymentMethod::query()
            ->where('type', PaymentMethods::LIQPAY)
            ->first();

        if (!$paymentMethod) {
            return response('Payment method not found', 404);
        }

        $liqpay = new LiqPayService($paymentMethod);

        try {
            if (!$liqpay->validateSignature($validated['data'], $validated['signature'])) {
                return response('Invalid signature', 400);
            }

            $payload = $liqpay->decodeData($validated['data']);
        } catch (Throwable $exception) {
            Log::warning('LiqPay callback validation failed: ' . $exception->getMessage());
            return response('Invalid callback', 400);
        }

        $reference = (string) ($payload['order_id'] ?? '');
        $status = (string) ($payload['status'] ?? '');

        if ($reference === '' || $status === '') {
            return response('Bad request', 400);
        }

        $payment = Payment::query()
            ->where('provider', PaymentMethods::LIQPAY->value)
            ->where('merchant_payment_id', $reference)
            ->first();

        if ($payment) {
            $statusUpdater->apply($payment, $status, $payload);
            return response('OK', 200);
        }

        // Legacy callbacks used the numeric order ID as LiqPay order_id.
        if (ctype_digit($reference) && ($order = Order::find((int) $reference))) {
            $this->applyLegacyOrderStatus($order, $status);
        }

        return response('OK', 200);
    }

    private function applyLegacyOrderStatus(Order $order, string $providerStatus): void
    {
        $status = strtolower($providerStatus);

        if (in_array($status, ['success', 'paid', 'sandbox'], true)) {
            $order->update(['status' => OrderStatus::PAID, 'paid_at' => $order->paid_at ?? now()]);
        } elseif (in_array($status, ['expired', 'cancelled', 'canceled'], true) && $order->status === OrderStatus::PENDING_PAYMENT) {
            $order->update(['status' => OrderStatus::CANCELLED]);
        }
    }
}
