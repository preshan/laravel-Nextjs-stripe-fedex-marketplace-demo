<?php

namespace App\Support;

use App\Models\Order;
use App\Models\ShippingLabel;
use Illuminate\Support\Facades\URL;

class SignedUrlService
{
    public function orderShowUrl(Order $order, int $days = 7): string
    {
        return URL::temporarySignedRoute(
            'orders.show',
            now()->addDays($days),
            ['orderNumber' => $order->order_number]
        );
    }

    public function labelShowUrl(ShippingLabel $label, int $days = 30): string
    {
        return URL::temporarySignedRoute(
            'labels.show',
            now()->addDays($days),
            ['label' => $label->id]
        );
    }
}
