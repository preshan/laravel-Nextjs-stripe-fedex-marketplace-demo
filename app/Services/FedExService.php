<?php

namespace App\Services;

use App\DTO\ShippingAddress;
use App\Services\FedEx\FedExCarrier;

/**
 * Backward-compatible alias for FedExCarrier.
 *
 * @deprecated Prefer injecting App\Contracts\Shipping\ShippingCarrier
 */
class FedExService extends FedExCarrier
{
    /**
     * @param  array<string, mixed>|ShippingAddress  $address
     * @return array<string, mixed>
     */
    public function quote(array|ShippingAddress $address, float $weightOz, string $currency = 'USD'): array
    {
        if (is_array($address)) {
            $address = ShippingAddress::fromArray($address);
        }

        return parent::quote($address, $weightOz, $currency);
    }
}
