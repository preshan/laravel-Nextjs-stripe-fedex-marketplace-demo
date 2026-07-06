<?php

namespace App\Http\Resources;

use App\Models\Order;
use App\Support\SignedUrlService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $signedUrls = app(SignedUrlService::class);

        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'status' => $this->status,
            'payment_status' => $this->payment_status,
            'currency' => $this->currency,
            'subtotal_cents' => $this->subtotal_cents,
            'shipping_cents' => $this->shipping_cents,
            'total_cents' => $this->total_cents,
            'subtotal' => round($this->subtotal_cents / 100, 2),
            'shipping' => round($this->shipping_cents / 100, 2),
            'total' => round($this->total_cents / 100, 2),
            'formatted_total' => $this->formattedTotal(),
            'settlement' => [
                'currency' => $this->settlement_currency,
                'rate' => $this->settlement_rate,
                'total_cents' => $this->settlement_total_cents,
                'total' => round($this->settlement_total_cents / 100, 2),
                'formatted' => $this->formattedSettlement(),
            ],
            'shipping_address' => [
                'name' => $this->shipping_name,
                'email' => $this->shipping_email,
                'phone' => $this->shipping_phone,
                'line1' => $this->shipping_line1,
                'line2' => $this->shipping_line2,
                'city' => $this->shipping_city,
                'state' => $this->shipping_state,
                'postal_code' => $this->shipping_postal_code,
                'country' => $this->shipping_country,
            ],
            'shipping_service' => $this->shipping_service,
            'shipping_zone' => $this->shipping_zone,
            'package_weight_oz' => $this->package_weight_oz,
            'paid_at' => optional($this->paid_at)?->toIso8601String(),
            'created_at' => optional($this->created_at)?->toIso8601String(),
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer?->id,
                'email' => $this->customer?->email,
                'name' => $this->customer?->name,
                'phone' => $this->customer?->phone,
                'stripe_customer_id' => $this->customer?->stripe_customer_id,
                'stripe_payload' => $this->customer?->stripe_payload,
            ]),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'designer' => $item->designer,
                'unit_price_cents' => $item->unit_price_cents,
                'quantity' => $item->quantity,
                'line_total_cents' => $item->line_total_cents,
                'currency' => $item->currency,
            ])),
            'shipping_label' => $this->whenLoaded('shippingLabel', fn () => $this->shippingLabel ? [
                'id' => $this->shippingLabel->id,
                'carrier' => $this->shippingLabel->carrier,
                'service' => $this->shippingLabel->service,
                'tracking_number' => $this->shippingLabel->tracking_number,
                'label_url' => $signedUrls->labelShowUrl($this->shippingLabel),
                'label_format' => $this->shippingLabel->label_format,
                'label_source' => $this->shippingLabel->label_source,
                'label_source_label' => self::labelSourceLabel($this->shippingLabel->label_source),
                'postage_cents' => $this->shippingLabel->postage_cents,
                'is_demo' => $this->shippingLabel->is_demo,
                'printed_at' => optional($this->shippingLabel->printed_at)?->toIso8601String(),
            ] : null),
        ];
    }

    public static function labelSourceLabel(?string $source): string
    {
        return match ($source) {
            'fedex_sandbox_pdf' => 'FedEx sandbox PDF',
            'fedex_sandbox_pdf_retry' => 'FedEx sandbox PDF (test address)',
            'html_fallback' => 'HTML fallback',
            'html_no_credentials' => 'HTML demo (no FedEx credentials)',
            default => 'Unknown',
        };
    }
}
