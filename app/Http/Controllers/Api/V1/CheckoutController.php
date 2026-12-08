<?php
namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentMethods;
use App\Events\OrderCreated;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Bundle;
use App\Models\PaymentMethod;
use App\Models\Payment;
use App\Models\Product;
use App\Services\CheckoutService;
use App\Services\LiqPayService;
use App\Services\MonobankPay;
use App\Services\WayForPayPay;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Throwable;
use App\Enums\PaymentStatus;

class CheckoutController extends Controller
{
    public function __construct(
        protected CheckoutService $checkoutService,
    ) {}

    public function __invoke(CreateOrderRequest $request)
    {
        $cart = $request->attributes->get('cart');

        if (!$cart || $cart->items->isEmpty()) {
            return response()->json([
                'message' => 'Cart is empty',
            ], 422);
        }

        try {
            $order = $this->checkoutService->checkout(
                $cart,
                $request->validated()
            );

            event(new OrderCreated($order));
        } catch (ValidationException $e) {
            throw $e;
        }

        $paymentMethod = PaymentMethod::active()->find(
            $order->payment_data['payment_method_id'] ?? null
        );

        if (!$paymentMethod) {
            abort(422, 'Payment method is not available.');
        }

        $payment = [
            'type' => $paymentMethod->type->value,
            'data' => [],
        ];

        if (in_array($paymentMethod->type, [
            PaymentMethods::LIQPAY,
            PaymentMethods::PLATA_BY_MONO,
            PaymentMethods::WAYFORPAY,
        ], true)) {
            $attempt = Payment::create([
                'order_id' => $order->id,
                'payment_method_id' => $paymentMethod->id,
                'provider' => $paymentMethod->type->value,
                'status' => PaymentStatus::PENDING,
                'amount' => $order->total,
                'currency' => 'UAH',
                'merchant_payment_id' => (string) Str::uuid(),
                'last_attempt_at' => now(),
            ]);

            try {
                $payment['data'] = match ($paymentMethod->type) {
                    PaymentMethods::LIQPAY => $this->getPaymentService($paymentMethod)
                        ->generatePaymentForm($order, $attempt),
                    PaymentMethods::PLATA_BY_MONO => $this->getPaymentService($paymentMethod)
                        ->createInvoice($order, $attempt),
                    PaymentMethods::WAYFORPAY => $this->getPaymentService($paymentMethod)
                        ->generatePaymentForm($order, $attempt),
                };
                $payment['payment_id'] = $attempt->id;
            } catch (Throwable $exception) {
                $attempt->update([
                    'status' => PaymentStatus::FAILED,
                    'failure_reason' => $exception->getMessage(),
                ]);

                throw $exception;
            }
        }

        return response()->json([
            'data' => new OrderResource(
                $order->load([
                    'certificates',
                    'items.entity' => function (MorphTo $morphTo) {
                        $morphTo->morphWith([
                            Product::class => [
                                'sluggable',
                            ],

                            Bundle::class => [
                                'items.product.sluggable',
                            ],
                        ]);
                    },
                ])
            ),
            'payment' => $payment,
        ])->cookie(cookie()->forget('cart_token'));
    }

    private function getPaymentService(PaymentMethod $paymentMethod): LiqPayService | MonobankPay | WayForPayPay
    {
        return match ($paymentMethod->type) {
            PaymentMethods::LIQPAY => new LiqPayService($paymentMethod),
            PaymentMethods::PLATA_BY_MONO => new MonobankPay($paymentMethod),
            PaymentMethods::WAYFORPAY => new WayForPayPay($paymentMethod),
        };
    }
}
