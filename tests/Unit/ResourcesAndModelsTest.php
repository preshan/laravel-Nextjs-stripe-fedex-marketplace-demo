<?php

use App\Http\Resources\OrderResource;
use App\Http\Resources\ProductResource;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingLabel;
use App\Support\SignedUrlService;

it('formats order totals and shipping address lines', function () {
    $order = Order::factory()->paid()->create([
        'currency' => 'USD',
        'total_cents' => 5650,
        'settlement_currency' => 'USD',
        'settlement_total_cents' => 5650,
        'shipping_line2' => 'Suite 5',
    ]);

    expect($order->formattedTotal())->toBe('USD 56.50')
        ->and($order->formattedSettlement())->toBe('USD 56.50')
        ->and($order->shippingAddressLines())->toContain('Suite 5');
});

it('maps label source labels', function () {
    expect(OrderResource::labelSourceLabel('fedex_sandbox_pdf'))->toBe('FedEx sandbox PDF')
        ->and(OrderResource::labelSourceLabel('html_fallback'))->toBe('HTML fallback')
        ->and(OrderResource::labelSourceLabel(null))->toBe('Unknown');
});

it('builds signed order and label urls', function () {
    $order = Order::factory()->paid()->create();
    $label = ShippingLabel::query()->create([
        'order_id' => $order->id,
        'carrier' => 'FedEx',
        'service' => 'FedEx Ground',
        'tracking_number' => '794600000000',
        'label_format' => 'PDF',
        'label_source' => 'fedex_sandbox_pdf',
        'label_path' => 'labels/test.pdf',
        'postage_cents' => 500,
        'currency' => 'USD',
        'carrier_payload' => [],
        'is_demo' => true,
        'printed_at' => now(),
    ]);

    $service = app(SignedUrlService::class);

    expect($service->orderShowUrl($order))->toContain('signature=')
        ->and($service->labelShowUrl($label))->toContain('signature=');
});

it('serializes product formatted price', function () {
    $product = Product::factory()->create([
        'price_cents' => 4500,
        'currency' => 'USD',
    ]);

    $payload = (new ProductResource($product))->toArray(request());

    expect($payload['formatted_price'])->toBe('USD 45.00')
        ->and($payload['price'])->toBe(45.0);
});
