<?php

namespace App\Services\FedEx;

use App\DTO\ShippingAddress;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FedExRateClient
{
    public function __construct(private readonly FedExAuthClient $auth) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchRates(ShippingAddress $address, float $weightOz): array
    {
        $weightLb = max(0.1, round($weightOz / 16, 2));
        $payload = [
            'accountNumber' => [
                'value' => config('services.fedex.account_number'),
            ],
            'requestedShipment' => [
                'shipper' => [
                    'address' => [
                        'postalCode' => config('services.fedex.origin_postal_code', '10001'),
                        'countryCode' => config('services.fedex.origin_country', 'US'),
                        'city' => config('services.fedex.origin_city', 'New York'),
                        'stateOrProvinceCode' => config('services.fedex.origin_state', 'NY'),
                    ],
                ],
                'recipient' => [
                    'address' => [
                        'postalCode' => $address->postalCode,
                        'countryCode' => $address->country,
                        'city' => $address->city,
                        'stateOrProvinceCode' => $address->state ?? $address->region ?? '',
                    ],
                ],
                'shipDatestamp' => now()->format('Y-m-d'),
                'pickupType' => 'DROPOFF_AT_FEDEX_LOCATION',
                'rateRequestType' => ['LIST', 'ACCOUNT'],
                'requestedPackageLineItems' => [[
                    'weight' => [
                        'units' => 'LB',
                        'value' => $weightLb,
                    ],
                ]],
            ],
        ];

        $response = Http::withToken($this->auth->accessToken())
            ->acceptJson()
            ->post(rtrim(config('services.fedex.base_url'), '/').'/rate/v1/rates/quotes', $payload);

        if (! $response->successful()) {
            Log::warning('FedEx rate quote failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [];
        }

        $details = data_get($response->json(), 'output.rateReplyDetails', []);
        $options = [];

        foreach ($details as $detail) {
            $serviceType = data_get($detail, 'serviceType');
            $serviceName = data_get($detail, 'serviceName') ?: FedExServiceCatalog::label($serviceType);
            $amount = (float) data_get($detail, 'ratedShipmentDetails.0.totalNetCharge', 0);
            if ($amount <= 0) {
                $amount = (float) data_get($detail, 'ratedShipmentDetails.0.totalBaseCharge', 0);
            }
            if ($amount <= 0 || ! $serviceType) {
                continue;
            }

            $options[] = [
                'service' => $serviceName,
                'service_code' => $serviceType,
                'amount_cents' => (int) round($amount * 100),
                'eta_days' => data_get($detail, 'operationalDetail.deliveryDate')
                    ? 'See FedEx'
                    : 'Varies',
            ];
        }

        return collect($options)
            ->unique('service_code')
            ->sortBy('amount_cents')
            ->values()
            ->take(5)
            ->all();
    }
}
