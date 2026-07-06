<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Shipping\ShippingCarrier;
use App\DTO\ShippingAddress;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShippingQuoteRequest;
use App\Models\Product;

class ShippingController extends Controller
{
    public function quote(ShippingQuoteRequest $request, ShippingCarrier $carrier)
    {
        $data = $request->validated();

        $products = Product::query()
            ->whereIn('id', collect($data['items'])->pluck('product_id'))
            ->get()
            ->keyBy('id');

        $weight = 0.0;
        $currency = $data['currency'] ?? 'USD';

        foreach ($data['items'] as $item) {
            $product = $products->get($item['product_id']);
            if (! $product) {
                continue;
            }
            $weight += $product->weight_oz * $item['quantity'];
            $currency = $product->currency;
        }

        $quote = $carrier->quote(ShippingAddress::fromArray($data['address']), $weight, $currency);

        return response()->json([
            'data' => [
                ...$quote,
                'weight_oz' => $weight,
                'options' => collect($quote['options'])->map(fn ($option) => [
                    ...$option,
                    'amount' => round($option['amount_cents'] / 100, 2),
                    'formatted' => strtoupper($currency).' '.number_format($option['amount_cents'] / 100, 2),
                ]),
            ],
        ]);
    }
}
