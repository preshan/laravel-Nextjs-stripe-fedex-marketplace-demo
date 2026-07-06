<?php

use App\Models\Order;
use App\Models\ShippingLabel;
use App\Support\SignedUrlService;
use Illuminate\Support\Facades\Storage;

it('requires signed url to download labels', function () {
    Storage::fake('public');

    $order = Order::factory()->paid()->create();
    Storage::disk('public')->put('labels/test.pdf', '%PDF-1.4');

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

    $this->get("/api/labels/{$label->id}")->assertForbidden();

    $signedUrl = app(SignedUrlService::class)->labelShowUrl($label);
    $this->get($signedUrl)
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});

it('returns 404 when label file is missing', function () {
    Storage::fake('public');

    $order = Order::factory()->paid()->create();
    $label = ShippingLabel::query()->create([
        'order_id' => $order->id,
        'carrier' => 'FedEx',
        'service' => 'FedEx Ground',
        'tracking_number' => '794600000001',
        'label_format' => 'PDF',
        'label_source' => 'fedex_sandbox_pdf',
        'label_path' => 'labels/missing.pdf',
        'postage_cents' => 500,
        'currency' => 'USD',
        'carrier_payload' => [],
        'is_demo' => true,
        'printed_at' => now(),
    ]);

    $signedUrl = app(SignedUrlService::class)->labelShowUrl($label);
    $this->get($signedUrl)->assertNotFound();
});
