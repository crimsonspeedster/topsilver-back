<?php
namespace App\Http\Controllers\Api\V1\Cart;

use App\Enums\ProductTypes;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCartItemRequest;
use App\Http\Resources\CartResource;
use App\Models\Bundle;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartItemsController extends Controller
{
    public function __construct(
        protected CartService $cartService,
    ) {}

    public function store(StoreCartItemRequest $request)
    {
        $cartObject = $this->cartService->getOrCreateCart($request);
        $cart = $cartObject['cart'];
        $data = $request->validated();

        $cart = DB::transaction(function () use ($cart, $data) {
            $entity = $this->resolveEntity($data['entity_type'], $data['entity_id']);

            if (!$entity) {
                abort(404, 'Entity not found');
            }

            $variant = null;
            $availableStock = 999;

            if ($entity instanceof Product) {
                if (!empty($data['product_variant_id'])) {
                    $variant = ProductVariant::with('product')
                        ->lockForUpdate()
                        ->findOrFail($data['product_variant_id']);
                }

                $availableStock = $this->cartService->getAvailableStock($entity, $variant);
            }

            if ($entity instanceof Bundle) {
                if (!$entity->active) {
                    abort(422, 'This bundle is not available anymore');
                }
            }

            $item = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('entity_id', $entity->id)
                ->where('entity_type', $entity::class)
                ->when(
                    $data['product_variant_id'] ?? null,
                    fn ($q) => $q->where('product_variant_id', $data['product_variant_id']),
                    fn ($q) => $q->whereNull('product_variant_id')
                )
                ->lockForUpdate()
                ->first();

            $existingQty = $item?->quantity ?? 0;
            $newQty = $existingQty + $data['quantity'];

            if ($newQty > $availableStock) {
                abort(422, 'Not enough stock available');
            }

            if ($item) {
                $item->increment('quantity', $data['quantity']);
            } else {
                CartItem::create([
                    'cart_id' => $cart->id,
                    'entity_id' => $entity->id,
                    'entity_type' => $entity::class,
                    'product_variant_id' => $variant?->id,
                    'quantity' => $data['quantity'],
                    'price' => $this->getEntityPrice($entity, $variant),
                ]);
            }

            if (
                $entity instanceof Product &&
                $entity->type !== ProductTypes::COMPANION
            ) {
                $this->syncCompanionQuantity($cart);
            }

            return $this->cartService->recalculateCart($cart);
        });

        $response = response()->json([
            'data' => new CartResource(
                $this->cartService->loadCartItems($cart),
            ),
        ]);

        if ($cartObject['new_token']) {
            $response->cookie(
                'cart_token',
                $cartObject['new_token'],
                60 * 24 * 3,
            );
        }

        return $response;
    }

    public function update(int $id, Request $request)
    {
        $cart = $request->attributes->get('cart');

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $cart = DB::transaction(function () use ($cart, $id, $validated) {
            $item = CartItem::query()
                ->where('id', $id)
                ->where('cart_id', $cart->id)
                ->with(['entity'])
                ->lockForUpdate()
                ->firstOrFail();

            $entity = $item->entity;

            if (!$entity) {
                abort(404, 'Cart item entity not found');
            }

            if ($entity instanceof Product) {
                $availableStock = $this->cartService->getAvailableStock(
                    $entity,
                    $item->product_variant_id
                        ? ProductVariant::find($item->product_variant_id)
                        : null
                );

                if ($validated['quantity'] > $availableStock) {
                    abort(422, 'Not enough stock available');
                }
            }

            if ($entity instanceof Bundle) {
                if (!$entity->active) {
                    abort(422, 'This bundle is not available anymore');
                }
            }

            $item->update([
                'quantity' => $validated['quantity'],
            ]);

            if ($entity instanceof Product && $entity->type !== ProductTypes::COMPANION) {
                $this->syncCompanionQuantity($cart);
            }

            return $this->cartService->recalculateCart($cart);
        });

        return response()->json([
            'data' => new CartResource(
                $this->cartService->loadCartItems($cart),
            ),
        ]);
    }

    public function destroy(int $id, Request $request)
    {
        $cart = $request->attributes->get('cart');

        abort_if(!$cart, 404);

        $cart = DB::transaction(function () use ($cart, $id) {
            $item = CartItem::where('id', $id)
                ->where('cart_id', $cart->id)
                ->lockForUpdate()
                ->firstOrFail();

            $entity = $item->entity;
            $item->delete();

            if ($entity instanceof Product && $entity->type !== ProductTypes::COMPANION) {
                $this->syncCompanionQuantity($cart);
            }

            return $this->cartService->recalculateCart($cart);
        });

        return response()->json([
            'data' => new CartResource(
                $this->cartService->loadCartItems($cart),
            ),
        ]);
    }

    private function resolveEntity(string $type, int $id): ?Model
    {
        return match ($type) {
            'product' => Product::find($id),
            'bundle' => Bundle::find($id),
            default => null,
        };
    }

    private function getEntityPrice(Model $entity, ?ProductVariant $variant = null): float
    {
        if ($entity instanceof Product) {
            return $variant?->price_on_sale ?? $variant?->price ?? $entity->price_on_sale ?? $entity->price;
        }

        if ($entity instanceof Bundle) {
            return $entity->price;
        }

        return 0;
    }

    private function syncCompanionQuantity($cart): void
    {
        $companion = Product::query()->where('type', ProductTypes::COMPANION)->first();

        if (!$companion) {
            return;
        }

        $companionIds = Product::query()
            ->where('type', ProductTypes::COMPANION)
            ->pluck('id');

        $items = CartItem::query()
            ->where('cart_id', $cart->id)
            ->where('entity_type', Product::class)
            ->whereIn('entity_id', $companionIds)
            ->whereNull('product_variant_id')
            ->lockForUpdate()
            ->get();

        $item = $items->firstWhere('entity_id', $companion->id) ?? $items->first();

        $quantity = CartItem::query()
            ->where('cart_id', $cart->id)
            ->where('entity_type', Product::class)
            ->whereNotIn('entity_id', $companionIds)
            ->sum('quantity');

        // Older cart behavior could leave multiple COMPANION rows behind.
        $items->where('id', '!=', $item?->id)->each->delete();

        if ($quantity <= 0) {
            $item?->delete();
        } elseif ($item) {
            $item->update(['quantity' => $quantity]);
        } else {
            CartItem::create([
                'cart_id' => $cart->id,
                'entity_id' => $companion->id,
                'entity_type' => Product::class,
                'product_variant_id' => null,
                'quantity' => $quantity,
                'price' => $this->getEntityPrice($companion),
            ]);
        }
    }
}
