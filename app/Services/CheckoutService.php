<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ShippingMethods;
use App\Models\Bundle;
use App\Models\Cart;
use App\Models\Certificate;
use App\Models\Coupon;
use App\Models\NPWarehouse;
use App\Models\OneClickRequest;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\Shop;
use App\Models\UkrPoshtaCity;
use App\Models\UkrPoshtaOffice;
use App\Models\UkrPoshtaRegion;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private CartService $cartService,
        private BonusService $bonusService,
    ) {}

    public function createOrderInOneClick(array $data): OneClickRequest
    {
        return DB::transaction(function () use ($data) {
            $product = Product::query()->findOrFail($data['product_id']);
            $variant = null;
            $variantObject = null;
            $total = $product->price_on_sale ?? $product->price;

            if (!empty($data['variant_id'])) {
                $variant = ProductVariant::query()
                    ->with(['attributeTerms.attribute'])
                    ->where('id', $data['variant_id'])
                    ->where('product_id', $product->id)
                    ->firstOrFail();

                $total = $variant->price_on_sale ?? $variant->price;
            }

            if ($variant) {
                $variantObject['id'] = $variant->id;
                $variantObject['external_id'] = $variant->external_id;

                foreach ($variant->attributeTerms as $attributeTerm) {
                    $variantObject['attributes'][] = [
                        'attribute_name' => $attributeTerm->attribute->title,
                        'attribute_value' => $attributeTerm->title,
                    ];
                }
            }

            return OneClickRequest::create([
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'user_id' => auth()?->user()?->id,
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'comment' => $data['comment'] ?? null,
                'total' => $total,
                'product_variant' => $variantObject,
                'product_name' => $product->title,
                'product_image' => $product->getFirstMediaUrl('media'),
                'status' => OrderStatus::PENDING_PAYMENT,
            ]);
        });
    }

    public function checkout(Cart $cart, array $data): Order
    {
        return DB::transaction(function () use ($cart, $data) {
            $cart->load([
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
                'items.variant.attributeTerms',
                'coupon',
                'certificates',
            ]);

            if ($cart->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Cart is empty',
                ]);
            }

            $cart = $this->cartService->recalculateCart($cart);
            $this->validateStock($cart);
            $this->validateCertificates($cart);

            [$shippingMethod, $shippingData] = $this->resolveShipping($data);
            [$paymentMethod, $paymentData] = $this->resolvePayment($data);
            $couponData = $this->resolveCouponData($cart);

            $order = $this->createOrder(
                $cart,
                $data,
                $cart->subtotal,
                $cart->total,
                $shippingMethod,
                $shippingData,
                $paymentMethod,
                $paymentData,
                $couponData,
            );

            $user = $order->user;

            $this->attachCertificates($cart, $order);
            $this->createOrderItemsAndUpdateStock($order, $cart);
            $this->consumeCoupon($cart);

            if ($cart->bonuses_used > 0 && $user) {
                $this->bonusService->spend(
                    $user,
                    $cart->bonuses_used,
                );
            }

            $this->clearCart($cart);

            return $order;
        });
    }

    private function attachCertificates(Cart $cart, Order $order): void
    {
        $certificates = $cart->certificates;

        if ($certificates->isEmpty()) {
            return;
        }

        $order->certificates()->attach($certificates->modelKeys());

        Certificate::whereIn('id', $certificates->modelKeys())
            ->update(['is_used' => true]);
    }

    private function validateCertificates(Cart $cart): void
    {
        $certificates = Certificate::whereIn(
            'id',
            $cart->certificates->modelKeys()
        )
            ->lockForUpdate()
            ->get();

        foreach ($certificates as $certificate) {
            if ($certificate->is_used) {
                throw ValidationException::withMessages([
                    'certificate' => 'Certificate already used',
                ]);
            }

            if (
                !is_null($certificate->expires_at)
                && $certificate->expires_at->isPast()
            ) {
                throw ValidationException::withMessages([
                    'certificate' => 'Certificate expired',
                ]);
            }

            if (is_null($certificate->activated_at)) {
                throw ValidationException::withMessages([
                    'certificate' => 'Certificate is not activated',
                ]);
            }
        }
    }

    private function validateStock(Cart $cart): void
    {
        $max = 999;

        foreach ($cart->items as $item) {
            $entity = null;

            switch ($item->entity_type) {
                case Bundle::class:
                    $entity = Bundle::where('id', $item->entity_id)
                        ->lockForUpdate()
                        ->first();
                    break;
                case Product::class:
                    $entity = Product::where('id', $item->entity_id)
                        ->lockForUpdate()
                        ->first();
                    break;
                default:
                    break;
            }

            if (!$entity) {
                throw ValidationException::withMessages([
                    'product' => "Entity {$item->entity_id} not found",
                ]);
            }

            $variant = null;

            if ($item->entity_type === Product::class && $item->product_variant_id) {
                $variant = ProductVariant::where('id', $item->product_variant_id)
                    ->lockForUpdate()
                    ->first();

                if (!$variant) {
                    throw ValidationException::withMessages([
                        'variant' => "Variant {$item->product_variant_id} not found",
                    ]);
                }
            }

            $available = $this->getAvailableStock($entity, $variant, $max);

            if ($item->quantity > $available) {
                throw ValidationException::withMessages([
                    'stock' => "Not enough stock for entity {$entity->id}",
                ]);
            }
        }
    }

    private function resolveShipping(array $data): array
    {
        $shippingMethod = ShippingMethod::findOrFail($data['shipping_method_id']);

        $shippingData = [
            'shipping_method_id' => $shippingMethod->id,
            'shipping_method_name' => $shippingMethod->name,
            'shipping_method_type' => $shippingMethod->type->value,
        ];

        switch ($shippingMethod->type) {
            case ShippingMethods::LOCAL_PICKUP:
                $shop = Shop::with(['city.region'])
                    ->findOrFail($data['shop_id']);

                $shippingData['external_id'] = $shop->external_id;
                $shippingData['shop_address'] = $shop->title . ' (' . $shop->address . ') (' . $shop->city->name . ') (' . $shop->city->region->name . ')';
                $shippingData['shop_link'] = $shop->address_link;
                $shippingData['shop_phone'] = $shop->phone;
                break;
            case ShippingMethods::NOVA_POSHTA_WAREHOUSE:
                $warehouse = NPWarehouse::query()
                    ->with(['city.area'])
                    ->where('ref', $data['np_warehouse_ref'])
                    ->firstOrFail();

                $shippingData['np_area'] = $warehouse->city?->area?->name;
                $shippingData['np_city'] = $warehouse->city?->name;
                $shippingData['np_warehouse'] = $warehouse->name;
                $shippingData['np_warehouse_address'] = $warehouse->address;
                $shippingData['np_warehouse_type'] = $warehouse->type;
                $shippingData['np_warehouse_ref'] = $warehouse->ref;
                $shippingData['np_area_ref'] = $warehouse->city?->area?->ref;
                $shippingData['np_city_ref'] = $warehouse->city?->ref;
                $shippingData['np_ttn'] = null;
                break;
            case ShippingMethods::NOVA_POSHTA_COURIER:
                $shippingData['np_street_ref'] = $data['np_street_ref'];
                $shippingData['np_street_name'] = $data['np_street_name'];
                $shippingData['np_locality_ref'] = $data['np_locality_ref'];
                $shippingData['np_locality_name'] = $data['np_locality_name'];
                $shippingData['np_locality_type'] = $data['np_locality_type'];
                $shippingData['np_area_name'] = $data['np_area_name'];
                $shippingData['np_house_number'] = $data['np_house_number'];
                $shippingData['np_apartment_number'] = $data['np_apartment_number'];
                $shippingData['np_ttn'] = null;
                break;
            case ShippingMethods::UKR_POSHTA:
                $office = UkrPoshtaOffice::query()
                    ->with('city.region')
                    ->where('ref', $data['ukr_poshta_office_ref'])
                    ->firstOrFail();

                $shippingData['ukr_poshta_region_ref'] = $office->city?->region?->ref;
                $shippingData['ukr_poshta_city_ref'] = $office->city?->ref;
                $shippingData['ukr_poshta_office_ref'] = $office->ref;
                $shippingData['ukr_poshta_office_postcode'] =  $office->postcode;
                $shippingData['ukr_poshta_office_address'] = $office->address;
                $shippingData['ukr_poshta_city_name'] = $office->city?->name_ua;
                $shippingData['ukr_poshta_region_name'] = $office->city?->region?->name_ua;
                break;
            default:
                break;
        }

        return [$shippingMethod, $shippingData];
    }

    private function resolveCouponData(Cart $cart): array
    {
        $coupon = $cart->coupon;

        if (!$coupon) {
            return [
                'coupon_code' => null,
                'coupon_type' => null,
                'coupon_value' => null,
            ];
        }

        return [
            'coupon_code' => $coupon->code,
            'coupon_type' => $coupon->type,
            'coupon_value' => $coupon->value,
        ];
    }

    private function consumeCoupon(Cart $cart): void
    {
        if (!$cart->coupon) {
            return;
        }

        Coupon::where('id', $cart->coupon->id)
            ->lockForUpdate()
            ->increment('used_count');
    }

    private function resolvePayment(array $data): array
    {
        $paymentMethod = PaymentMethod::findOrFail($data['payment_method_id']);

        $paymentData = [
            'payment_method_id' => $paymentMethod->id,
            'payment_method_name' => $paymentMethod->name,
            'payment_method_type' => $paymentMethod->type->value,
        ];

        return [$paymentMethod, $paymentData];
    }

    private function createOrder(
        Cart $cart,
        array $data,
        float $subtotal,
        float $total,
        $shippingMethod,
        array $shippingData,
        $paymentMethod,
        array $paymentData,
        array $couponData,
    ): Order {
        return Order::create([
            'public_token' => hash('sha256', (string) Str::uuid()),

            'status' => OrderStatus::PENDING_PAYMENT,
            'subtotal' => $subtotal,
            'total' => $total,
            'paid_at' => null,

            'coupon_code' => $couponData['coupon_code'],
            'coupon_type' => $couponData['coupon_type'],
            'coupon_value' => $couponData['coupon_value'],

            'notes' => $data['notes'] ?? null,

            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'middle_name' => $data['middle_name'] ?? null,
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,

            'shipping_type' => $shippingMethod->type,
            'shipping_data' => $shippingData,

            'payment_type' => $paymentMethod->type,
            'payment_data' => $paymentData,

            'bonuses_used' => $cart->bonuses_used,

            'user_id' => $cart->user_id,
        ]);
    }

    private function createOrderItemsAndUpdateStock(Order $order, Cart $cart): void
    {
        foreach ($cart->items as $item) {
            $entity = $item->entity;
            $variant = $item->variant?->loadMissing(['attributeTerms.attribute']);
            $price = $this->getItemPrice($entity, $variant);
            $variantObject = null;

            if ($variant) {
                $variantObject['id'] = $variant->id;
                $variantObject['external_id'] = $variant->external_id;

                foreach ($variant->attributeTerms as $attributeTerm) {
                    $variantObject['attributes'][] = [
                        'attribute_name' => $attributeTerm->attribute->title,
                        'attribute_value' => $attributeTerm->title,
                    ];
                }
            }

            switch ($item->entity_type) {
                case Product::class:
                    $order->items()->create([
                        'external_id' => $entity->external_id,
                        'entity_id' => $entity->id,
                        'entity_type' => $item->entity_type,
                        'entity_name' => $entity->title,
                        'entity_image' => $entity->getFirstMediaUrl('media'),
                        'entity_price' => $price,
                        'product_variant' => $variantObject,
                        'quantity' => $item->quantity,
                        'total' => $price * $item->quantity,
                    ]);

                    $this->decrementStock($entity, $variant, $item->quantity);
                    break;

                case Bundle::class:
                    $order->items()->create([
                        'external_id' => $entity->external_id,
                        'entity_id' => $entity->id,
                        'entity_type' => $item->entity_type,
                        'entity_name' => $entity->title,
                        'entity_image' => null,
                        'entity_price' => $price,
                        'product_variant' => null,
                        'quantity' => $item->quantity,
                        'total' => $price * $item->quantity,
                    ]);
                    break;
            }
        }
    }

    private function clearCart(Cart $cart): void
    {
        $cart->items()->delete();
        $cart->delete();
    }

    private function getItemPrice(Product|Bundle $entity, ?ProductVariant $variant): float
    {
        if ($entity instanceof Product ) {
            if ($variant) {
                return $variant->price_on_sale ?? $variant->price;
            }

            return $entity->price_on_sale ?? $entity->price;
        }

        return $entity->price;
    }

    private function getAvailableStock(Product|Bundle $entity, ?ProductVariant $variant, int $max): int
    {
        if ($entity instanceof Product ) {
            if ($variant) {
                return $entity->manage_stock ? min($variant->stock, $max) : $max;
            }

            return $entity->manage_stock ? min($entity->stock, $max) : $max;
        }
        else {
            return $entity->active ? $max : 0;
        }
    }

    private function decrementStock(Product $product, ?ProductVariant $variant, int $qty): void
    {
        if (!$product->manage_stock) {
            return;
        }

        if ($variant) {
            $variant->decrementStock($qty);
        } else {
            $product->decrementStock($qty);
        }
    }
}
