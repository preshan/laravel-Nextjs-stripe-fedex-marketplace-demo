<?php

namespace App\Listeners;

use App\Contracts\Shipping\ShippingCarrier;
use App\Events\OrderPaid;

class CreateShippingLabel
{
    public function __construct(private readonly ShippingCarrier $carrier) {}

    public function handle(OrderPaid $event): void
    {
        $order = $event->order->loadMissing(['items', 'shippingLabel']);

        if ($order->shippingLabel) {
            return;
        }

        $this->carrier->createLabel($order);
    }
}
