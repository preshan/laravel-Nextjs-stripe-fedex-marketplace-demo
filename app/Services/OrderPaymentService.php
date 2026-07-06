<?php

namespace App\Services;

use App\Events\OrderPaid;
use App\Models\Order;

class OrderPaymentService
{
    /**
     * Persist payment fields and trigger fulfillment listeners (shipping label, etc.).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function completePayment(Order $order, array $attributes): Order
    {
        if ($order->payment_status === 'paid') {
            return $order->load(['items', 'customer', 'shippingLabel']);
        }

        $order->update($attributes);

        event(new OrderPaid($order->fresh()));

        return $order->fresh(['items', 'customer', 'shippingLabel']);
    }
}
