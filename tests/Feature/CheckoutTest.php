<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;

beforeEach(function () {
    useDemoIntegrations();
});

it('creates an order and demo checkout session', function () {
    $product = Product::factory()->create([
        'price_cents' => 9000,
        'currency' => 'USD',
        'weight_oz' => 8,
    ]);

    $this->postJson('/api/checkout', checkoutPayload($product->id, [
        'items' => [['product_id' => $product->id, 'quantity' => 2]],
    ]))
        ->assertCreated()
        ->assertJsonPath('data.order.payment_status', 'unpaid')
        ->assertJsonPath('data.checkout.mode', 'demo')
        ->assertJsonStructure([
            'data' => ['order', 'checkout', 'order_access_url', 'access_token'],
        ]);

    $this->assertDatabaseHas('orders', [
        'shipping_email' => 'jane@example.com',
        'payment_status' => 'unpaid',
    ]);
});

it('rejects mixed currency cart items', function () {
    $usd = Product::factory()->create(['currency' => 'USD']);
    $gbp = Product::factory()->create(['currency' => 'GBP']);

    $this->postJson('/api/checkout', checkoutPayload($usd->id, [
        'items' => [
            ['product_id' => $usd->id, 'quantity' => 1],
            ['product_id' => $gbp->id, 'quantity' => 1],
        ],
    ]))->assertStatus(422);
});

it('marks order paid via complete demo when demo mode is enabled', function () {
    $checkout = createCheckoutOrder();

    $this->postJson('/api/orders/'.$checkout['order']['order_number'].'/complete-demo')
        ->assertOk()
        ->assertJsonPath('data.payment_status', 'paid');
});

it('allows complete demo for stripe orders when demo mode is enabled', function () {
    config(['services.stripe.secret' => 'sk_test_example']);

    $product = Product::factory()->create();
    $order = Order::factory()->create([
        'stripe_checkout_session_id' => 'cs_test_live123',
        'payment_status' => 'unpaid',
        'currency' => 'USD',
        'subtotal_cents' => 4500,
        'shipping_cents' => 1500,
        'total_cents' => 6000,
        'settlement_rate' => 1,
        'settlement_currency' => 'USD',
        'settlement_total_cents' => 6000,
        'shipping_name' => 'Jane',
        'shipping_email' => 'jane@example.com',
        'shipping_line1' => '101 Main Street',
        'shipping_city' => 'Seattle',
        'shipping_state' => 'WA',
        'shipping_postal_code' => '98104',
        'shipping_country' => 'US',
        'package_weight_oz' => 16,
    ]);

    OrderItem::query()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_name' => $product->name,
        'designer' => $product->designer,
        'unit_price_cents' => $product->price_cents,
        'quantity' => 1,
        'line_total_cents' => $product->price_cents,
        'currency' => $product->currency,
    ]);

    $this->postJson('/api/orders/'.$order->order_number.'/complete-demo')
        ->assertOk()
        ->assertJsonPath('data.payment_status', 'paid');
});
