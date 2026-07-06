<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Payment\PaymentGateway;
use App\Contracts\Shipping\ShippingCarrier;
use App\Http\Controllers\Controller;
use App\Models\Product;

class IntegrationStatusController extends Controller
{
    public function __invoke(PaymentGateway $stripeService, ShippingCarrier $fedExService)
    {
        return response()->json([
            'data' => [
                'demo_mode' => (bool) config('app.demo_mode'),
                'catalog' => [
                    'active_products' => Product::query()->where('is_active', true)->count(),
                ],
                'stripe' => $stripeService->status(),
                'fedex' => $fedExService->status(),
            ],
        ]);
    }
}
