<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    useAdminAuth();
    useDemoIntegrations();
});

it('lists orders for admin', function () {
    createPaidOrder();

    $this->getJson('/api/admin/orders', adminHeaders())
        ->assertOk()
        ->assertJsonStructure(['data' => [['order_number', 'payment_status']]]);
});

it('filters orders by payment status', function () {
    createPaidOrder();
    Order::factory()->create(['payment_status' => 'unpaid']);

    $this->getJson('/api/admin/orders?payment_status=paid', adminHeaders())
        ->assertOk()
        ->assertJsonPath('data.0.payment_status', 'paid');
});

it('shows a single order with relations', function () {
    $order = createPaidOrder();

    $this->getJson('/api/admin/orders/'.$order->id, adminHeaders())
        ->assertOk()
        ->assertJsonPath('data.order_number', $order->order_number)
        ->assertJsonStructure(['data' => ['customer', 'items', 'shipping_label']]);
});

it('rejects label generation for unpaid orders', function () {
    $checkout = createCheckoutOrder();

    $this->postJson('/api/admin/orders/'.$checkout['order']['id'].'/label', [], adminHeaders())
        ->assertStatus(422);
});

it('generates labels for paid orders', function () {
    Storage::fake('public');
    fedexSandboxConfig();

    Http::fake([
        'https://apis-sandbox.fedex.com/oauth/token' => Http::response([
            'access_token' => 'fedex-token',
            'expires_in' => 3600,
        ]),
        'https://apis-sandbox.fedex.com/ship/v1/shipments' => Http::response([
            'output' => [
                'transactionShipments' => [[
                    'masterTrackingNumber' => '794611122233',
                    'pieceResponses' => [[
                        'trackingNumber' => '794611122233',
                        'packageDocuments' => [[
                            'encodedLabel' => base64_encode('%PDF-1.4 test'),
                        ]],
                    ]],
                ]],
            ],
        ]),
    ]);

    $order = Order::factory()->paid()->create();

    $this->postJson('/api/admin/orders/'.$order->id.'/label', [], adminHeaders())
        ->assertOk()
        ->assertJsonPath('data.label_source', 'fedex_sandbox_pdf')
        ->assertJsonStructure(['data' => ['label_url', 'tracking_number']]);
});

it('lists customers for admin', function () {
    $order = createPaidOrder();

    $this->getJson('/api/admin/customers', adminHeaders())
        ->assertOk()
        ->assertJsonFragment(['email' => $order->shipping_email]);
});

it('shows a customer with orders', function () {
    $order = createPaidOrder();
    $customer = Customer::query()->where('email', $order->shipping_email)->firstOrFail();

    $this->getJson('/api/admin/customers/'.$customer->id, adminHeaders())
        ->assertOk()
        ->assertJsonPath('data.email', $customer->email)
        ->assertJsonStructure(['data' => ['orders']]);
});

it('returns settlement summary', function () {
    createPaidOrder(Product::factory()->create(['currency' => 'GBP', 'price_cents' => 10000]));

    $this->getJson('/api/admin/settlements', adminHeaders())
        ->assertOk()
        ->assertJsonStructure(['data' => ['by_currency', 'totals', 'note']]);
});
