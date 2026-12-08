<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class WayForPayPay
{
    private const PURCHASE_URL = 'https://secure.wayforpay.com/pay';

    private string $merchantAccount;
    private string $merchantSecret;
    private string $merchantDomain;

    public function __construct(private PaymentMethod $paymentMethod)
    {
        $this->merchantAccount = (string) ($paymentMethod->config['merchant_account'] ?? '');
        $this->merchantSecret = (string) ($paymentMethod->config['merchant_secret'] ?? '');
        $configuredDomain = (string) ($paymentMethod->config['merchant_domain'] ?? '');
        $this->merchantDomain = $configuredDomain !== ''
            ? $configuredDomain
            : (string) (parse_url(config('app.url'), PHP_URL_HOST) ?? '');
    }

    public function generatePaymentForm(Order $order, Payment $payment): array
    {
        $this->assertConfigured();

        // A single order line guarantees that WayForPay's signed line totals
        // equal the amount charged, including discounts and bonuses.
        $params = [
            'merchantAccount' => $this->merchantAccount,
            'merchantDomainName' => $this->merchantDomain,
            'transactionType' => 'PURCHASE',
            'merchantTransactionSecureType' => 'AUTO',
            'apiVersion' => 1,
            'language' => 'UA',
            'returnUrl' => config('app.frontend_url') . '/payment/result?order_id=' . $order->id,
            'serviceUrl' => route('payments.wayforpay.callback'),
            'orderReference' => $payment->merchant_payment_id,
            'orderDate' => $order->created_at?->timestamp ?? now()->timestamp,
            'amount' => number_format((float) $payment->amount, 2, '.', ''),
            'currency' => $payment->currency,
            'productName' => ["Order #{$order->id}"],
            'productPrice' => [number_format((float) $payment->amount, 2, '.', '')],
            'productCount' => [1],
            'clientFirstName' => $order->first_name,
            'clientLastName' => $order->last_name,
            'clientEmail' => $order->email,
            'clientPhone' => $order->phone,
        ];

        $params['merchantSignature'] = $this->signPurchase($params);

        $response = Http::asForm()
            ->acceptJson()
            ->timeout(20)
            ->post(self::PURCHASE_URL . '?behavior=offline', $params)
            ->throw()
            ->json();

        $paymentUrl = $response['url'] ?? null;
        if (!is_string($paymentUrl) || !str_starts_with($paymentUrl, 'https://secure.wayforpay.com/')) {
            throw new RuntimeException('WayForPay did not return a valid payment URL.');
        }

        $form = ['url' => $paymentUrl];

        $payment->update([
            'request_payload' => $params,
            'response_payload' => $response,
            'last_attempt_at' => now(),
        ]);

        return $form;
    }

    public function validateCallback(array $payload, ?string $rawBody = null): bool
    {
        $this->assertConfigured();

        if (($payload['merchantAccount'] ?? null) !== $this->merchantAccount) {
            return false;
        }

        $fields = [
            'merchantAccount',
            'orderReference',
            'amount',
            'currency',
            'authCode',
            'cardPan',
            'transactionStatus',
            'reasonCode',
        ];
        $signedPayload = $payload;
        if ($rawBody && preg_match('/"amount"\s*:\s*("(?:[^"\\\\]|\\\\.)*"|-?\d+(?:\.\d+)?)/', $rawBody, $matches)) {
            $rawAmount = $matches[1];
            $signedPayload['amount'] = str_starts_with($rawAmount, '"')
                ? (json_decode($rawAmount, true) ?? '')
                : $rawAmount;
        }

        $signature = hash_hmac('md5', $this->joinFields($signedPayload, $fields), $this->merchantSecret);

        return isset($payload['merchantSignature'])
            && hash_equals($signature, (string) $payload['merchantSignature']);
    }

    public function acknowledgement(string $orderReference): array
    {
        $time = time();
        $status = 'accept';
        $signature = hash_hmac(
            'md5',
            implode(';', [$orderReference, $status, $time]),
            $this->merchantSecret
        );

        return [
            'orderReference' => $orderReference,
            'status' => $status,
            'time' => $time,
            'signature' => $signature,
        ];
    }

    private function signPurchase(array $params): string
    {
        $fields = [
            $params['merchantAccount'],
            $params['merchantDomainName'],
            $params['orderReference'],
            $params['orderDate'],
            $params['amount'],
            $params['currency'],
            ...$params['productName'],
            ...$params['productCount'],
            ...$params['productPrice'],
        ];

        return hash_hmac('md5', implode(';', $fields), $this->merchantSecret);
    }

    private function joinFields(array $data, array $fields): string
    {
        return implode(';', array_map(
            fn (string $field) => isset($data[$field]) ? (string) $data[$field] : '',
            $fields
        ));
    }

    private function assertConfigured(): void
    {
        if (!$this->merchantAccount || !$this->merchantSecret || !$this->merchantDomain) {
            throw new RuntimeException('WayForPay merchant account, secret, and domain must be configured.');
        }
    }
}
