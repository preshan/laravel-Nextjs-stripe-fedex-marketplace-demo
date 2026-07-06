<?php

namespace App\Services;

use App\Contracts\Shipping\ShippingCarrier;
use App\DTO\CheckoutData;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly ShippingCarrier $shippingCarrier,
        private readonly SettlementService $settlementService,
    ) {}

    public function createFromCheckout(array|CheckoutData $payload): Order
    {
        $checkout = $payload instanceof CheckoutData ? $payload : CheckoutData::fromArray($payload);
        $items = collect($checkout->items);

        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'Cart is empty.']);
        }

        $productIds = $items->pluck('product_id')->all();
        $products = Product::query()->whereIn('id', $productIds)->where('is_active', true)->get()->keyBy('id');

        $lines = [];
        $subtotal = 0;
        $weight = 0.0;
        $currency = null;

        foreach ($items as $item) {
            $product = $products->get($item['product_id']);
            if (! $product) {
                throw ValidationException::withMessages(['items' => 'Invalid product in cart.']);
            }

            $qty = max(1, (int) $item['quantity']);
            $lineTotal = $product->price_cents * $qty;
            $subtotal += $lineTotal;
            $weight += $product->weight_oz * $qty;

            if ($currency && $currency !== $product->currency) {
                throw ValidationException::withMessages([
                    'items' => 'Cart items must share one currency for checkout. Split multi-currency items into separate orders.',
                ]);
            }

            $currency ??= $product->currency;

            $lines[] = [
                'product' => $product,
                'quantity' => $qty,
                'line_total_cents' => $lineTotal,
            ];
        }

        $address = $checkout->shippingAddress;
        $quote = $this->shippingCarrier->quote($address, $weight, $currency ?? 'USD');
        $selectedService = $checkout->shippingService ?? data_get($quote, 'options.0.service_code');
        $option = collect($quote['options'])->firstWhere('service_code', $selectedService)
            ?? collect($quote['options'])->first();

        $shippingCents = (int) ($option['amount_cents'] ?? 0);
        $total = $subtotal + $shippingCents;
        $settlement = $this->settlementService->settle($total, $currency ?? 'USD');

        return DB::transaction(function () use ($checkout, $lines, $subtotal, $shippingCents, $total, $weight, $currency, $address, $option, $quote, $settlement) {
            $order = Order::query()->create([
                'order_number' => 'ORD-'.strtoupper(Str::random(8)),
                'access_token' => Str::random(40),
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'currency' => $currency ?? 'USD',
                'subtotal_cents' => $subtotal,
                'shipping_cents' => $shippingCents,
                'total_cents' => $total,
                'shipping_name' => $checkout->customerName,
                'shipping_email' => $checkout->customerEmail,
                'shipping_phone' => $checkout->customerPhone,
                'shipping_line1' => $address->line1,
                'shipping_line2' => $address->line2,
                'shipping_city' => $address->city,
                'shipping_state' => $address->state ?? $address->region,
                'shipping_postal_code' => $address->postalCode,
                'shipping_country' => $address->country,
                'shipping_service' => $option['service'] ?? null,
                'shipping_zone' => $quote['zone'] ?? null,
                'package_weight_oz' => $weight,
                ...$settlement,
            ]);

            foreach ($lines as $line) {
                /** @var Product $product */
                $product = $line['product'];
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'designer' => $product->designer,
                    'unit_price_cents' => $product->price_cents,
                    'currency' => $product->currency,
                    'quantity' => $line['quantity'],
                    'weight_oz' => $product->weight_oz,
                    'line_total_cents' => $line['line_total_cents'],
                ]);
            }

            return $order->load('items');
        });
    }
}
