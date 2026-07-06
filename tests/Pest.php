<?php

use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->in('Unit');

function useDemoIntegrations(): void
{
    config([
        'services.stripe.secret' => null,
        'services.stripe.webhook_secret' => null,
        'services.fedex.client_id' => null,
        'services.fedex.client_secret' => null,
        'app.demo_mode' => true,
    ]);
}

function useAdminAuth(): void
{
    config([
        'services.admin.email' => 'admin@test.demo',
        'services.admin.password' => 'secret',
        'services.admin.token' => 'test-admin-token',
    ]);
}

function adminHeaders(): array
{
    return ['Authorization' => 'Bearer test-admin-token'];
}

function checkoutPayload(int $productId, array $overrides = []): array
{
    return array_merge([
        'customer' => [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '5555550100',
        ],
        'shipping_address' => [
            'line1' => '101 Main Street',
            'city' => 'Seattle',
            'state' => 'WA',
            'postal_code' => '98104',
            'country' => 'US',
        ],
        'items' => [
            ['product_id' => $productId, 'quantity' => 1],
        ],
    ], $overrides);
}

function fedexSandboxConfig(): void
{
    config([
        'services.fedex.client_id' => 'test-client',
        'services.fedex.client_secret' => 'test-secret',
        'services.fedex.account_number' => '740561073',
        'services.fedex.base_url' => 'https://apis-sandbox.fedex.com',
        'services.fedex.token_url' => 'https://apis-sandbox.fedex.com/oauth/token',
    ]);
}

function createCheckoutOrder(?Product $product = null): array
{
    $product ??= Product::factory()->create();
    useDemoIntegrations();

    return test()->postJson('/api/checkout', checkoutPayload($product->id))
        ->assertCreated()
        ->json('data');
}

function createPaidOrder(?Product $product = null): Order
{
    $checkout = createCheckoutOrder($product);
    $orderNumber = $checkout['order']['order_number'];

    test()->postJson("/api/orders/{$orderNumber}/complete-demo")->assertOk();

    return Order::query()->where('order_number', $orderNumber)->firstOrFail();
}
