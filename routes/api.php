<?php

use App\Http\Controllers\Api\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Api\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Api\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Api\Admin\SettlementController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\IntegrationStatusController;
use App\Http\Controllers\Api\LabelController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ShippingController;
use App\Http\Controllers\Api\StripeWebhookController;
use App\Http\Middleware\AdminTokenMiddleware;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'status' => 'ok',
    'service' => 'fashion-marketplace-api',
]))->name('health');

Route::get('/integrations/status', IntegrationStatusController::class)->name('integrations.status');

Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');

Route::middleware('throttle:60,1')->group(function () {
    Route::post('/shipping/quote', [ShippingController::class, 'quote'])->name('shipping.quote');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::post('/checkout/confirm', [CheckoutController::class, 'confirm'])->name('checkout.confirm');
});

Route::get('/orders/{orderNumber}', [CheckoutController::class, 'show'])
    ->middleware('order.access')
    ->name('orders.show');

Route::post('/orders/{orderNumber}/complete-demo', [CheckoutController::class, 'completeDemo'])
    ->middleware(['demo', 'throttle:30,1'])
    ->name('orders.complete-demo');

Route::post('/webhooks/stripe', StripeWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('webhooks.stripe');

Route::get('/labels/{label}', [LabelController::class, 'show'])
    ->middleware('signed')
    ->name('labels.show');

Route::prefix('admin')->group(function () {
    Route::post('/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('admin.login');

    Route::middleware(AdminTokenMiddleware::class)->group(function () {
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('admin.orders.index');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('admin.orders.show');
        Route::post('/orders/{order}/label', [AdminOrderController::class, 'createLabel'])->name('admin.orders.label');
        Route::get('/customers', [AdminCustomerController::class, 'index'])->name('admin.customers.index');
        Route::get('/customers/{customer}', [AdminCustomerController::class, 'show'])->name('admin.customers.show');
        Route::get('/settlements', [SettlementController::class, 'index'])->name('admin.settlements.index');
    });
});
