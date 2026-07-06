<?php

use App\Models\Order;
use App\Services\FedExService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

it('parses live sandbox rate response', function () {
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
                        'totalNetCharge' => 18.33,
                    ]],
                ]],
            ],
        ]),
    ]);

    $quote = app(FedExService::class)->quote([
        'postal_code' => '98104',
        'country' => 'US',
        'city' => 'Seattle',
        'state' => 'WA',
    ], 16, 'USD');

    expect($quote['mode'])->toBe('sandbox')
        ->and($quote['source'])->toBe('fedex_api')
        ->and($quote['options'][0]['amount_cents'])->toBe(1833);
});

it('falls back to zone rates when fedex api returns empty', function () {
    fedexSandboxConfig();

    Http::fake([
        'https://apis-sandbox.fedex.com/oauth/token' => Http::response([
            'access_token' => 'fedex-token',
            'expires_in' => 3600,
        ]),
        'https://apis-sandbox.fedex.com/rate/v1/rates/quotes' => Http::response([
            'output' => ['rateReplyDetails' => []],
        ]),
    ]);

    $quote = app(FedExService::class)->quote([
        'postal_code' => '98104',
        'country' => 'US',
        'state' => 'WA',
    ], 16, 'USD');

    expect($quote['source'])->toBe('zone_fallback')
        ->and($quote['options'])->not->toBeEmpty();
});

it('reports fedex status without credentials', function () {
    config([
        'services.fedex.client_id' => null,
        'services.fedex.client_secret' => null,
        'services.fedex.base_url' => 'https://apis-sandbox.fedex.com',
    ]);

    $status = app(FedExService::class)->status();

    expect($status['configured'])->toBeFalse()
        ->and($status['mode'])->toBe('sandbox')
        ->and($status['oauth_ok'])->toBeFalse();
});

it('reports fedex oauth success when token endpoint works', function () {
    fedexSandboxConfig();

    Http::fake([
        'https://apis-sandbox.fedex.com/oauth/token' => Http::response([
            'access_token' => 'fedex-token',
            'expires_in' => 3600,
        ]),
    ]);

    $status = app(FedExService::class)->status();

    expect($status['oauth_ok'])->toBeTrue();
});

it('creates html label without fedex credentials', function () {
    Storage::fake('public');
    config([
        'services.fedex.client_id' => null,
        'services.fedex.client_secret' => null,
    ]);

    $order = Order::factory()->paid()->create();
    $label = app(FedExService::class)->createLabel($order);

    expect($label->label_source)->toBe('html_no_credentials')
        ->and($label->label_format)->toBe('HTML')
        ->and($label->tracking_number)->not->toBeEmpty();
});

it('returns existing label without force regenerate', function () {
    Storage::fake('public');
    config([
        'services.fedex.client_id' => null,
        'services.fedex.client_secret' => null,
    ]);

    $order = Order::factory()->paid()->create();
    $first = app(FedExService::class)->createLabel($order);
    $second = app(FedExService::class)->createLabel($order->fresh(['shippingLabel']));

    expect($second->id)->toBe($first->id);
});
