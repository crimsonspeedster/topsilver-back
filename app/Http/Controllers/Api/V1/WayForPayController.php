<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentMethods;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentStatusUpdater;
use App\Services\WayForPayPay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class WayForPayController extends Controller
{
    public function callback(Request $request, PaymentStatusUpdater $statusUpdater)
    {
        $payload = $request->json()->all();
        if (!$payload) {
            $payload = $request->all();
        }

        $reference = (string) ($payload['orderReference'] ?? '');
        if ($reference === '' || empty($payload['transactionStatus'])) {
            return response()->json(['message' => 'Missing order reference or transaction status'], 400);
        }

        $payment = Payment::query()
            ->where('provider', PaymentMethods::WAYFORPAY->value)
            ->where('merchant_payment_id', $reference)
            ->with('paymentMethod')
            ->first();

        if (!$payment || !$payment->paymentMethod) {
            return response()->json(['message' => 'Payment not found'], 404);
        }

        $wayForPay = new WayForPayPay($payment->paymentMethod);

        try {
            if (!$wayForPay->validateCallback($payload, $request->getContent())) {
                Log::warning('WayForPay callback signature validation failed', [
                    'order_reference' => $reference,
                ]);
                return response()->json(['message' => 'Invalid signature'], 400);
            }
        } catch (Throwable $exception) {
            Log::error('WayForPay callback validation error: ' . $exception->getMessage());
            return response()->json(['message' => 'Callback validation failed'], 400);
        }

        if (
            isset($payload['amount']) &&
            round((float) $payload['amount'], 2) !== round((float) $payment->amount, 2)
        ) {
            return response()->json(['message' => 'Payment amount mismatch'], 400);
        }

        $statusUpdater->apply(
            $payment,
            (string) ($payload['transactionStatus'] ?? ''),
            $payload
        );

        return response()->json($wayForPay->acknowledgement($reference));
    }
}
