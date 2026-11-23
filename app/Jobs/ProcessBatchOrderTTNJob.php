<?php

namespace App\Jobs;

use App\Enums\IntegrationBatchStatus;
use App\Enums\IntegrationErrorCode;
use App\Enums\OrderStatus;
use App\Enums\ShippingMethods;
use App\Events\OrderStatusChanged;
use App\Models\IntegrationBatch;
use App\Models\IntegrationBatchError;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Throwable;

class ProcessBatchOrderTTNJob implements ShouldQueue
{
    use Dispatchable, Queueable, InteractsWithQueue, SerializesModels;

    public function __construct(
        public IntegrationBatch $batch
    ) {}

    /**
     * @throws Throwable
     */
    public function handle(): void
    {
        $lock = Cache::lock('orders-ttns-batch-import', 600);

        if (!$lock->get()) {
            return;
        }

        try {
            $this->batch->update([
                'status' => IntegrationBatchStatus::Processing,
                'processed_count' => 0,
                'failed_count' => 0,
                'started_at' => now(),
            ]);

            $data = is_string($this->batch->payload)
                ? json_decode($this->batch->payload, true)
                : $this->batch->payload;

            if (!is_array($data) || empty($data['items'])) {
                $this->failBatch('Empty payload');
                return;
            }

            $items = $data['items'];

            if (!is_array($items) || empty($items)) {
                $this->failBatch('Empty payload');
                return;
            }

            $processed = 0;
            $failed = 0;

            collect($items)
                ->chunk(200)
                ->each(function ($chunk) use (&$processed, &$failed) {
                    [$p, $f] = $this->processChunk($chunk->toArray());

                    $processed += $p;
                    $failed += $f;
                });

            $status = $failed > 0 ? IntegrationBatchStatus::PartialFailed : IntegrationBatchStatus::Completed;

            $this->batch->update([
                'status' => $status,
                'processed_count' => $processed,
                'failed_count' => $failed,
                'finished_at' => now(),
                'items_count' => count($items),
            ]);

        } catch (Throwable $e) {
            $this->failBatch($e->getMessage());

            throw $e;
        } finally {
            optional($lock)->release();
        }
    }

    private function processChunk(array $orders): array
    {
        $processed = 0;
        $failed = 0;

        foreach ($orders as $index => $item) {
            $publicToken = $item['public_token'] ?? null;

            $errors = $this->validateItem($item);

            if (!empty($errors)) {
                $failed++;

                foreach ($errors as $error) {
                    $this->logError(
                        index: $index,
                        code: $error['code']->value,
                        message: $error['message'],
                        field: $error['field'],
                        externalId: $publicToken,
                    );
                }

                continue;
            }

            $order = Order::where('public_token', $publicToken)->first();

            if (!$order) {
                $failed++;

                $this->logError(
                    index: $index,
                    code: IntegrationErrorCode::InvalidValue->value,
                    message: 'Order not found',
                    externalId: $publicToken,
                );

                continue;
            }

            $shipping_method = $order->shipping_type;

            if (!in_array($shipping_method, [
                ShippingMethods::NOVA_POSHTA_COURIER,
                ShippingMethods::NOVA_POSHTA_WAREHOUSE,
            ], true)) {
                $failed++;

                $this->logError(
                    index: $index,
                    code: IntegrationErrorCode::InvalidValue->value,
                    message: 'Available only for Nova Poshta shipping',
                    field: 'public_token',
                    externalId: $publicToken,
                );

                continue;
            }

            $shipping_data = $order->shipping_data;
            $shipping_data['np_ttn'] = $item['np_ttn'] ?? null;

            $order->update([
                'shipping_data' => $shipping_data,
            ]);

            $processed++;
        }

        return [$processed, $failed];
    }

    private function failBatch(string $message): void
    {
        $this->batch->update([
            'status' => IntegrationBatchStatus::Failed,
            'error_message' => mb_substr($message, 0, 10000),
            'finished_at' => now(),
        ]);
    }

    private function logError(
        int     $index,
        string  $code,
        string  $message,
        ?string $field = null,
        ?string $externalId = null,
    ): void
    {
        IntegrationBatchError::create([
            'integration_batch_id' => $this->batch->id,
            'item_index' => $index,
            'external_id' => $externalId,
            'field' => $field,
            'code' => $code,
            'message' => $message,
        ]);
    }

    private function rules(): array
    {
        return [
            'public_token' => [
                'required' => true,
            ],
            'np_ttn' => [
                'required' => true,
            ],
        ];
    }

    private function validateItem(array $item): array
    {
        $rules = $this->rules();
        $errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $item[$field] ?? null;

            $valueStr = is_string($value) ? trim($value) : $value;

            if (($fieldRules['required'] ?? false) && empty($valueStr)) {
                $errors[] = [
                    'field' => $field,
                    'code' => IntegrationErrorCode::Required,
                    'message' => ucfirst($field) . ' is required',
                ];
            }
        }

        return $errors;
    }
}
