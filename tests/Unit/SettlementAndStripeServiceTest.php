<?php

use App\Models\Order;
use App\Services\SettlementService;
use App\Services\StripeService;
use Illuminate\Support\Facades\Storage;

it('converts order totals into settlement currency', function () {
    config(['services.settlement.currency' => 'USD']);

    $result = app(SettlementService::class)->settle(10000, 'GBP');

    expect($result['settlement_currency'])->toBe('USD')
        ->and($result['settlement_total_cents'])->toBe(12700);
});

it('keeps usd amounts unchanged in usd settlement', function () {
    $result = app(SettlementService::class)->settle(5650, 'USD');

    expect($result['settlement_total_cents'])->toBe(5650)
        ->and($result['settlement_rate'])->toBe(1.0);
});

it('reports stripe demo mode without credentials', function () {
    config(['services.stripe.secret' => null, 'services.stripe.key' => null]);

    $status = app(StripeService::class)->status();

    expect($status['configured'])->toBeFalse()
        ->and($status['mode'])->toBe('demo');
});

it('reports stripe test mode with test secret', function () {
    config([
        'services.stripe.secret' => 'sk_test_example',
        'services.stripe.key' => 'pk_test_example',
        'services.stripe.webhook_secret' => 'whsec_example',
    ]);

    $status = app(StripeService::class)->status();

    expect($status['configured'])->toBeTrue()
        ->and($status['mode'])->toBe('test')
        ->and($status['webhook_secret_set'])->toBeTrue();
});

it('marks demo orders paid through stripe service', function () {
    Storage::fake('public');
    useDemoIntegrations();

    $order = Order::factory()->create([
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

    $paid = app(StripeService::class)->markDemoPaid($order);

    expect($paid->payment_status)->toBe('paid')
        ->and($paid->customer)->not->toBeNull()
        ->and($paid->shippingLabel)->not->toBeNull();
});
