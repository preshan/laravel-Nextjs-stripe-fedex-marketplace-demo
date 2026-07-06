<?php

namespace App\Services\FedEx;

use App\Models\Order;

class FedExLabelRenderer
{
    public function renderHtml(Order $order, string $tracking, bool $isDemo): string
    {
        $address = implode('<br>', array_map('e', $order->shippingAddressLines()));
        $service = e($order->shipping_service ?: 'FedEx Ground');
        $orderNumber = e($order->order_number);
        $postage = number_format($order->shipping_cents / 100, 2);
        $badge = $isDemo
            ? '<div style="color:#b45309;font-weight:700;">SANDBOX / DEMO LABEL — connect FedEx sandbox credentials for live labels</div>'
            : '';

        $originName = e(config('services.fedex.origin_name', 'Demo Warehouse'));
        $originCity = e(config('services.fedex.origin_city', 'New York'));
        $originState = e(config('services.fedex.origin_state', 'NY'));
        $originPostal = e(config('services.fedex.origin_postal_code', '10001'));

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>FedEx Label {$orderNumber}</title>
  <style>
    body { font-family: Arial, sans-serif; margin: 24px; }
    .label { border: 2px solid #4d148c; padding: 20px; max-width: 420px; }
    .brand { color: #4d148c; font-weight: 700; font-size: 22px; }
    .barcode { letter-spacing: 4px; font-size: 18px; font-weight: 700; margin: 16px 0; }
    .meta { font-size: 12px; color: #444; }
    @media print { button { display: none; } }
  </style>
</head>
<body>
  <button onclick="window.print()">Print Label</button>
  <div class="label">
    <div class="brand">FedEx</div>
    <h2>Shipping Label</h2>
    {$badge}
    <p><strong>Service:</strong> {$service}</p>
    <p><strong>Order:</strong> {$orderNumber}</p>
    <p><strong>Ship To:</strong><br>{$address}</p>
    <div class="barcode">*{$tracking}*</div>
    <p class="meta">Tracking: {$tracking}</p>
    <p class="meta">Postage: {$order->currency} {$postage}</p>
    <p class="meta">From: {$originName}, {$originCity}, {$originState} {$originPostal}</p>
  </div>
</body>
</html>
HTML;
    }
}
