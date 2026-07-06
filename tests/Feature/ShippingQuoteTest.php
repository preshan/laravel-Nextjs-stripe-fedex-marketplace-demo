<?php

use App\Models\Product;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    useDemoIntegrations();
});

it('returns zone fallback rates without fedex credentials', function () {
    $product = Product::factory()->create(['weight_oz' => 16]);

    $this->postJson('/api/shipping/quote', [
        'address' => [
            'line1' => '101 Main Street',
            'city' => 'Seattle',
            'state' => 'WA',
            'postal_code' => '98104',
            'country' => 'US',
        ],
        'items' => [
            ['product_id' => $product->id, 'quantity' => 1],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.source', 'zone_fallback')
        ->assertJsonStructure(['data' => ['options', 'zone', 'weight_oz']]);
});

it('validates shipping quote payload', function () {
    $this->postJson('/api/shipping/quote', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['address.line1', 'items']);
});

it('quotes via shipping controller with formatted prices', function () {
    fedexSandboxConfig();

    Http::fake([
        'https://apis-sandbox.fedex.com/oauth/token' => Http::response([
            'access_token' => 'fedex-token',
            'expires_in' => 3600,
        ]),
        'https://apis-sandbox.fedex.com/rate/v1/rates/quotes' => Http::response([
            'output' => [
                'rateReplyDetails' => [[
                    'serviceType' => 'FEDEX_GROUND',
                    'serviceName' => 'FedEx Ground',
                    'ratedShipmentDetails' => [[
                        'totalNetCharge' => 12.50,
                    ]],
                ]],
            ],
        ]),
    ]);

    $product = Product::factory()->create(['weight_oz' => 16]);

    $this->postJson('/api/shipping/quote', [
        'address' => [
            'line1' => '101 Main Street',
            'city' => 'Seattle',
            'state' => 'WA',
            'postal_code' => '98104',
            'country' => 'US',
        ],
        'items' => [
            ['product_id' => $product->id, 'quantity' => 1],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.source', 'fedex_api')
        ->assertJsonPath('data.options.0.formatted', 'USD 12.50');
});
