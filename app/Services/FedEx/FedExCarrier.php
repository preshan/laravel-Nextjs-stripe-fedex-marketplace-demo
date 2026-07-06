<?php

namespace App\Services\FedEx;

use App\Contracts\Shipping\ShippingCarrier;
use App\DTO\ShippingAddress;
use App\Models\Order;
use App\Models\ShippingLabel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class FedExCarrier implements ShippingCarrier
{
    public function __construct(
        private readonly FedExAuthClient $auth,
        private readonly FedExRateClient $rates,
        private readonly FedExShipClient $ship,
        private readonly FedExZoneResolver $zones,
        private readonly FedExLabelRenderer $renderer,
    ) {}

    public function quote(ShippingAddress $address, float $weightOz, string $currency = 'USD'): array
    {
        $region = strtoupper($address->state ?? $address->region ?? '');
        $zone = $this->zones->resolveZone($address->country, $region);
        $fallbackRates = $this->zones->zoneRates($zone, $weightOz);

        if ($this->auth->hasCredentials()) {
            try {
                $live = $this->rates->fetchRates($address, $weightOz);
                if (! empty($live)) {
                    return [
                        'mode' => 'sandbox',
                        'source' => 'fedex_api',
                        'fallback_reason' => null,
                        'zone' => $zone,
                        'currency' => $currency,
                        'options' => $live,
                    ];
                }

                return [
                    'mode' => 'demo',
                    'source' => 'zone_fallback',
                    'fallback_reason' => 'FedEx rate API returned no options.',
                    'zone' => $zone,
                    'currency' => $currency,
                    'options' => $fallbackRates,
                ];
            } catch (\Throwable $e) {
                report($e);

                return [
                    'mode' => 'demo',
                    'source' => 'zone_fallback',
                    'fallback_reason' => $e->getMessage(),
                    'zone' => $zone,
                    'currency' => $currency,
                    'options' => $fallbackRates,
                ];
            }
        }

        return [
            'mode' => 'demo',
            'source' => 'zone_fallback',
            'fallback_reason' => 'FedEx credentials are not configured.',
            'zone' => $zone,
            'currency' => $currency,
            'options' => $fallbackRates,
        ];
    }

    public function createLabel(Order $order, bool $force = false): ShippingLabel
    {
        if ($order->shippingLabel && ! $force) {
            return $order->shippingLabel;
        }

        if ($force && $order->shippingLabel) {
            $this->deleteLabelFile($order->shippingLabel);
            $order->shippingLabel->delete();
            $order->unsetRelation('shippingLabel');
        }

        $tracking = '7946'.str_pad((string) random_int(0, 999999999999), 12, '0', STR_PAD_LEFT);
        $isSandbox = str_contains((string) config('services.fedex.base_url'), 'sandbox');
        $labelFormat = 'HTML';
        $labelPath = null;
        $labelSource = $this->auth->hasCredentials() ? 'html_fallback' : 'html_no_credentials';
        $payload = [
            'carrier' => 'FedEx',
            'service' => $order->shipping_service ?: 'FedEx Ground',
            'tracking_number' => $tracking,
            'to' => [
                'name' => $order->shipping_name,
                'line1' => $order->shipping_line1,
                'line2' => $order->shipping_line2,
                'city' => $order->shipping_city,
                'state' => $order->shipping_state,
                'postal_code' => $order->shipping_postal_code,
                'country' => $order->shipping_country,
            ],
            'weight_oz' => $order->package_weight_oz,
            'postage_cents' => $order->shipping_cents,
        ];

        if ($this->auth->hasCredentials()) {
            try {
                $live = $this->ship->createLabel($order);
                $payload = array_merge($payload, $live);
                $tracking = $live['tracking_number'] ?? $tracking;

                if (! empty($live['label_pdf'])) {
                    $labelFormat = 'PDF';
                    $labelPath = 'labels/'.$order->order_number.'.pdf';
                    Storage::disk('public')->put($labelPath, $live['label_pdf']);
                    $labelSource = $live['label_source'] ?? 'fedex_sandbox_pdf';
                }
            } catch (\Throwable $e) {
                report($e);
                $payload['fallback_reason'] = $e->getMessage();
                Log::warning('FedEx live label failed, falling back to HTML', [
                    'order' => $order->order_number,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if (! $labelPath) {
            $html = $this->renderer->renderHtml($order, $tracking, $isSandbox || ! $this->auth->hasCredentials());
            $labelPath = 'labels/'.$order->order_number.'.html';
            Storage::disk('public')->put($labelPath, $html);
        }

        return ShippingLabel::query()->create([
            'order_id' => $order->id,
            'carrier' => 'FedEx',
            'service' => FedExServiceCatalog::label(FedExServiceCatalog::resolveType($order->shipping_service)),
            'tracking_number' => $tracking,
            'label_format' => $labelFormat,
            'label_source' => $labelSource,
            'label_path' => $labelPath,
            'postage_cents' => $order->shipping_cents,
            'currency' => $order->currency,
            'carrier_payload' => $payload,
            'is_demo' => $isSandbox,
            'printed_at' => now(),
        ]);
    }

    public function status(): array
    {
        $configured = $this->auth->hasCredentials();
        $base = (string) config('services.fedex.base_url');
        $mode = str_contains($base, 'sandbox') ? 'sandbox' : 'production';

        $tokenOk = false;
        $error = null;

        if ($configured) {
            try {
                $this->auth->accessToken(forceRefresh: true);
                $tokenOk = true;
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }

        return [
            'provider' => 'fedex',
            'configured' => $configured,
            'mode' => $mode,
            'base_url' => $base,
            'account_number_set' => filled(config('services.fedex.account_number')),
            'oauth_ok' => $tokenOk,
            'error' => $error,
        ];
    }

    private function deleteLabelFile(ShippingLabel $label): void
    {
        if ($label->label_path && Storage::disk('public')->exists($label->label_path)) {
            Storage::disk('public')->delete($label->label_path);
        }
    }
}
