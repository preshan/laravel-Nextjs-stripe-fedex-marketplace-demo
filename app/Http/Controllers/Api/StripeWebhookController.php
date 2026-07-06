<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Payment\PaymentGateway;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentGateway $stripeService)
    {
        try {
            $result = $stripeService->handleWebhook(
                $request->getContent(),
                $request->header('Stripe-Signature')
            );

            return response()->json([
                'received' => true,
                'handled' => $result['handled'] ?? false,
                'order_number' => data_get($result, 'order.order_number'),
            ]);
        } catch (\Throwable $e) {
            Log::error('Stripe webhook failed', ['error' => $e->getMessage()]);

            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
