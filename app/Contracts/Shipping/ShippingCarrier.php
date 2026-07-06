<?php

namespace App\Contracts\Shipping;

use App\DTO\ShippingAddress;
use App\Models\Order;
use App\Models\ShippingLabel;

interface ShippingCarrier
{
    /**
     * @return array{mode: string, source: string, fallback_reason: ?string, zone: string, currency: string, options: array<int, array<string, mixed>>}
     */
    public function quote(ShippingAddress $address, float $weightOz, string $currency = 'USD'): array;

    public function createLabel(Order $order, bool $force = false): ShippingLabel;

    /**
     * @return array<string, mixed>
     */
    public function status(): array;
}
