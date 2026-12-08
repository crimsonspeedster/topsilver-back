<?php

use App\Http\Controllers\Api\V1\Auth\ForgotPasswordController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Auth\ResetPasswordController;
use App\Http\Controllers\Api\V1\Cart\CartBonusesController;
use App\Http\Controllers\Api\V1\Cart\CartCertificateController;
use App\Http\Controllers\Api\V1\Cart\CartController;
use App\Http\Controllers\Api\V1\Cart\CartCouponController;
use App\Http\Controllers\Api\V1\Cart\CartItemsController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\CityController;
use App\Http\Controllers\Api\V1\CheckoutSuccessController;
use App\Http\Controllers\Api\V1\LiqPayController;
use App\Http\Controllers\Api\V1\MenuController;
use App\Http\Controllers\Api\V1\MonopayController;
use App\Http\Controllers\Api\V1\NPController;
use App\Http\Controllers\Api\V1\UkrPoshtaController;
use App\Http\Controllers\Api\V1\PageController;
use App\Http\Controllers\Api\V1\PaymentMethodsController;
use App\Http\Controllers\Api\V1\ProductsController;
use App\Http\Controllers\Api\V1\EmailVerificationController;
use App\Http\Controllers\Api\V1\ResendEmailVerificationController;
use App\Http\Controllers\Api\V1\ReviewsController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\SettingsController;
use App\Http\Controllers\Api\V1\ShippingMethodsController;
use App\Http\Controllers\Api\V1\ShopsController;
use App\Http\Controllers\Api\V1\ShopsPickupController;
use App\Http\Controllers\Api\V1\SlugResolverController;
use App\Http\Controllers\Api\V1\SubscribersController;
use App\Http\Controllers\Api\V1\TaxonomyController;
use App\Http\Controllers\Api\V1\User\BonusController;
use App\Http\Controllers\Api\V1\User\OrdersController;
use App\Http\Controllers\Api\V1\User\UserController;
use App\Http\Controllers\Api\V1\User\UserUpdateController;
use App\Http\Controllers\Api\V1\User\SendEmailVerificationController;
use App\Http\Controllers\Api\V1\WishlistController;
use App\Http\Controllers\Api\V1\WayForPayController;
use App\Http\Controllers\Api\V1\BuyInOneClickController;
use App\Http\Controllers\Api\V1\Integrations\OneC\TaxonomySyncController;
use App\Http\Controllers\Api\V1\Integrations\OneC\PromotionSyncController;
use App\Http\Controllers\Api\V1\Integrations\OneC\ShopsSyncController;
use App\Http\Controllers\Api\V1\Integrations\OneC\ProductsSyncController;
use App\Http\Controllers\Api\V1\Integrations\OneC\BundlesSyncController;
use App\Http\Controllers\Api\V1\Integrations\OneC\SyncCompleteController;
use App\Http\Controllers\Api\V1\Integrations\OneC\ProductVariantSyncController;
use App\Http\Controllers\Api\V1\Integrations\OneC\LabelsSyncController;
use App\Http\Controllers\Api\V1\Integrations\OneC\CertificatesSyncController;
use App\Http\Controllers\Api\V1\Integrations\OneC\CouponsSyncController;
use App\Http\Controllers\Api\V1\Integrations\OneC\BonusesSyncController;
use App\Http\Controllers\Api\V1\Integrations\OneC\UsersGetController;
use App\Http\Controllers\Api\V1\Integrations\OneC\OrdersGetController;
use App\Http\Controllers\Api\V1\Integrations\OneC\OneClickBuySyncController;
use App\Http\Controllers\Api\V1\Integrations\OneC\AttributesSyncController;
use App\Http\Controllers\Api\V1\Integrations\OneC\AttributeTermsSyncController;
use App\Http\Controllers\Api\V1\Integrations\OneC\BatchController;
use App\Http\Middleware\ResolveCart;
use App\Http\Middleware\OneCAuthMiddleware;
use App\Http\Middleware\ResolveWishlist;
use Illuminate\Support\Facades\Route;


Route::prefix('v1')->group(function () {
    Route::prefix('integrations/1c')->middleware([OneCAuthMiddleware::class])->group(function () {
        Route::get('/jobs/{batch}', [BatchController::class, 'status']);

        Route::post('/taxonomy/{entity}', [TaxonomySyncController::class, 'update']);
        Route::post('/taxonomy/{entity}/delete', [TaxonomySyncController::class, 'delete']);

        Route::post('/promotions', [PromotionSyncController::class, 'update']);
        Route::post('/promotions/delete', [PromotionSyncController::class, 'delete']);

        Route::post('/products', [ProductsSyncController::class, 'update']);
        Route::post('/products/prices', [ProductsSyncController::class, 'price']);
        Route::post('/products/stocks', [ProductsSyncController::class, 'stock']);
        Route::post('/products/shops', [ProductsSyncController::class, 'shops']);
        Route::post('/products/delete', [ProductsSyncController::class, 'delete']);

        Route::post('/bundles', [BundlesSyncController::class, 'update']);
        Route::post('/bundles/prices', [BundlesSyncController::class, 'price']);
        Route::post('/bundles/stocks', [BundlesSyncController::class, 'stock']);
        Route::post('/bundles/delete', [BundlesSyncController::class, 'delete']);

        Route::post('/product-variants', [ProductVariantSyncController::class, 'update']);
        Route::post('/product-variants/prices', [ProductVariantSyncController::class, 'price']);
        Route::post('/product-variants/stocks', [ProductVariantSyncController::class, 'stock']);
        Route::post('/product-variants/delete', [ProductVariantSyncController::class, 'delete']);

        Route::post('/labels', [LabelsSyncController::class, 'update']);
        Route::post('/labels/delete', [LabelsSyncController::class, 'delete']);

        Route::post('/shops', [ShopsSyncController::class, 'update']);
        Route::post('/shops/delete', [ShopsSyncController::class, 'delete']);

        Route::post('/certificates', [CertificatesSyncController::class, 'update']);

        Route::post('/coupons', [CouponsSyncController::class, 'update']);
        Route::post('/coupons/delete', [CouponsSyncController::class, 'delete']);

        Route::post('/bonuses', [BonusesSyncController::class, 'update']);

        Route::post('/attributes', [AttributesSyncController::class, 'update']);
        Route::post('/attributes/delete', [AttributesSyncController::class, 'delete']);

        Route::post('/attribute-terms', [AttributeTermsSyncController::class, 'update']);
        Route::post('/attribute-terms/delete', [AttributeTermsSyncController::class, 'delete']);

        Route::get('/users', UsersGetController::class);

        Route::get('/orders', [OrdersGetController::class, 'show']);
        Route::post('/orders/create', [OrdersGetController::class, 'create']);
        Route::post('/orders/update', [OrdersGetController::class, 'update']);
        Route::post('/orders/rebuild', [OrdersGetController::class, 'rebuild']);
        Route::post('/orders/ttn', [OrdersGetController::class, 'ttn']);

        Route::get('/one-click-orders', [OneClickBuySyncController::class, 'show']);

        Route::post('/sync/complete', [SyncCompleteController::class, 'update']);
    });

    Route::middleware('throttle:api')->group(function () {
        Route::get('/slug-resolver/{slug}', [SlugResolverController::class, 'resolver']);
        Route::get('/slug-resolver/{slug}/seo', [SlugResolverController::class, 'seo']);

        Route::get('/home', [PageController::class, 'home']);
        Route::get('/home/seo', [PageController::class, 'home_seo']);

        Route::get('/shops', [ShopsController::class, 'index']);

        Route::get('/taxonomies/{type}/products/{id}', [TaxonomyController::class, 'show']);
        Route::get('/taxonomies/{type}/collections', [TaxonomyController::class, 'index']);

        Route::prefix('reference')->group(function () {
            Route::get('/cities', [CityController::class, 'cities']);
            Route::get('/categories', [CategoryController::class, 'categories']);
            Route::get('/payment-methods', PaymentMethodsController::class);
            Route::get('/shipping-methods', ShippingMethodsController::class);
            Route::get('/shops-pickup', ShopsPickupController::class);
        });

        Route::get('/menus', [MenuController::class, 'index']);
        Route::get('/menus/{location:name}', [MenuController::class, 'show']);

        Route::get('/settings', [SettingsController::class, 'index']);
        Route::get('/settings/{key}', [SettingsController::class, 'show']);

        Route::get('/products/batch', [ProductsController::class, 'batch']);

        Route::get('/products/{product}', [ProductsController::class, 'preview']);
        Route::get('/products/{product}/reviews', [ReviewsController::class, 'index']);
        Route::get('/reviews/{review}', [ReviewsController::class, 'replies']);
        Route::get('/checkout/success/{token}', [CheckoutSuccessController::class, 'show']);

        Route::prefix('nova-poshta')->group(function () {
            Route::get('/areas', [NPController::class, 'areas']);
            Route::get('/areas/{areaRef}/cities', [NPController::class, 'citiesByArea']);
            Route::get('/cities/{cityRef}/warehouses', [NPController::class, 'warehousesByCity']);

            Route::get('/locality', [NPController::class, 'localities']);
            Route::get('/locality/{localityRef}/streets', [NPController::class, 'streetsByCity']);
        });

        Route::prefix('ukr-poshta')->group(function () {
            Route::get('/regions', [UkrPoshtaController::class, 'regions']);
            Route::get('/regions/{regionId}/cities', [UkrPoshtaController::class, 'citiesByRegion']);
            Route::get('/regions/{regionId}/cities/{cityId}/offices', [UkrPoshtaController::class, 'officesByCity']);
        });
    });

    Route::middleware('throttle:search')->get('/search', [SearchController::class, 'index']);

    Route::middleware('throttle:subscribe')->post('/subscribe', [SubscribersController::class, 'store']);
    Route::get('/unsubscribe/{token}', [SubscribersController::class, 'unsubscribe']);

    Route::middleware('throttle:notifications')->post('/products/{product}/notifications', [ProductsController::class, 'notifications']);

    Route::middleware('throttle:buy_in_one_click')->post('/buy-in-one-click', BuyInOneClickController::class);

    Route::middleware('throttle:login')->post('/login', LoginController::class);
    Route::middleware('throttle:register')->post('/register', RegisterController::class);
    Route::middleware('throttle:forgot-password')->post('/forgot-password', ForgotPasswordController::class);
    Route::middleware('throttle:reset-password')->post('/reset-password', ResetPasswordController::class);

    Route::post('/payments/liqpay/callback', [LiqpayController::class, 'callback'])
        ->name('payments.liqpay.callback');
    Route::post('/payments/monobank/callback', [MonopayController::class, 'callback'])
        ->name('payments.monobank.callback');
    Route::post('/payments/wayforpay/callback', [WayForPayController::class, 'callback'])
        ->name('payments.wayforpay.callback');

    Route::middleware('throttle:email-verify')
        ->post('/email/verify', EmailVerificationController::class);
    Route::middleware('throttle:6,1')
        ->post('/email/resend', ResendEmailVerificationController::class);

    Route::middleware([ResolveCart::class])->group(function () {
        Route::get('/cart', [CartController::class, 'show']);

        Route::middleware('throttle:cart')->group(function () {
            Route::post('/cart/items', [CartItemsController::class, 'store']);
            Route::patch('/cart/items/{id}', [CartItemsController::class, 'update']);
            Route::delete('/cart/items/{id}', [CartItemsController::class, 'destroy']);

            Route::post('/cart/coupon', [CartCouponController::class, 'store']);
            Route::delete('/cart/coupon', [CartCouponController::class, 'destroy']);
        });

        Route::middleware('throttle:checkout')->post('/checkout', CheckoutController::class);
    });

    Route::middleware([ResolveWishlist::class])->group(function () {
        Route::get('/wishlist', [WishlistController::class, 'show']);

        Route::middleware('throttle:wishlist')->group(function () {
            Route::post('/wishlist/items', [WishlistController::class, 'store']);
            Route::delete('/wishlist/items/{product_id}', [WishlistController::class, 'destroy']);
        });
    });

    Route::middleware(['auth:sanctum'])->group(function () {
        Route::post('/logout', LogoutController::class);
        Route::post('/products/{product}/reviews', [ReviewsController::class, 'store']);
        Route::middleware('throttle:email-verify')->post('/email/verification-notification', SendEmailVerificationController::class);

        Route::prefix('me')->group(function () {
            Route::get('/', UserController::class);

            Route::patch('/profile', [UserUpdateController::class, 'profile']);
            Route::patch('/password', [UserUpdateController::class, 'password']);

            Route::get('/bonuses', BonusController::class);

            Route::get('/orders', [OrdersController::class, 'index']);
            Route::get('/orders/{order}', [OrdersController::class, 'show']);
        });
    });

    Route::middleware(['auth:sanctum', ResolveCart::class, 'throttle:cart'])->group(function () {
        Route::patch('/cart/bonuses', [CartBonusesController::class, 'apply']);

        Route::middleware('throttle:certificates')->post('/cart/certificates', [CartCertificateController::class, 'store']);

        Route::delete('/cart/certificates/{certificate}', [CartCertificateController::class, 'destroy']);
    });
});
