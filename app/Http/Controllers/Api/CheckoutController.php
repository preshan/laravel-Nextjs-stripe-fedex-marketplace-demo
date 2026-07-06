<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Payment\PaymentGateway;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\ConfirmCheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use App\Support\SignedUrlService;

class CheckoutController extends Controller
{
    public function store(
        CheckoutRequest $request,
        OrderService $orderService,
        PaymentGateway $stripeService,
        SignedUrlService $signedUrls,
    ) {
        $data = $request->validated();
        $order = $orderService->createFromCheckout($data);

        $frontend = rtrim(config('app.frontend_url'), '/');
        $checkout = $stripeService->createCheckoutSession(
            $order,
            $frontend.'/checkout/success',
            $frontend.'/checkout/cancel'
        );

        if (($checkout['mode'] ?? '') === 'demo') {
            $order->update(['stripe_checkout_session_id' => $checkout['session_id']]);
        }

        return response()->json([
            'data' => [
                'order' => new OrderResource($order->load('items')),
                'checkout' => $checkout,
                'order_access_url' => $signedUrls->orderShowUrl($order),
                'access_token' => $order->access_token,
            ],
        ], 201);
    }

    public function show(string $orderNumber)
    {
        $order = Order::query()
            ->with(['items', 'customer', 'shippingLabel'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        return new OrderResource($order);
    }

    public function completeDemo(string $orderNumber, PaymentGateway $stripeService)
    {
        $order = Order::query()
            ->with(['items', 'customer', 'shippingLabel'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        if ($order->payment_status === 'paid') {
            return new OrderResource($order);
        }

        if (
            ! config('app.demo_mode')
            && ! str_starts_with((string) $order->stripe_checkout_session_id, 'demo_')
            && $stripeService->hasCredentials()
        ) {
            return response()->json(['message' => 'Live Stripe orders must complete via webhook or session confirm.'], 422);
        }

        return new OrderResource($stripeService->markDemoPaid($order));
    }

    public function confirm(ConfirmCheckoutRequest $request, PaymentGateway $stripeService)
    {
        $data = $request->validated();

        $order = $stripeService->confirmCheckoutSession(
            $data['session_id'],
            $data['order'] ?? null
        );

        return new OrderResource($order);
    }
}
