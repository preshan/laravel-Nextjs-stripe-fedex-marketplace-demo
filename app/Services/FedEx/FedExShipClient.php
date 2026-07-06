<?php

namespace App\Services\FedEx;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FedExShipClient
{
    public function __construct(private readonly FedExAuthClient $auth) {}

    /**
     * @return array<string, mixed>
     */
    public function createLabel(Order $order): array
    {
        $weightLb = max(0.1, round($order->package_weight_oz / 16, 2));
        $serviceType = FedExServiceCatalog::resolveType($order->shipping_service);
        $recipient = $this->recipientForShipment($order);

        try {
            return $this->submitShipmentLabel($order, $recipient, $serviceType, $weightLb, 'fedex_sandbox_pdf');
        } catch (\Throwable $e) {
            if (! $this->shouldRetryWithSandboxAddress($e)) {
                throw $e;
            }

            Log::info('Retrying FedEx sandbox label with test recipient address', [
                'order' => $order->order_number,
                'error' => $e->getMessage(),
            ]);

            return $this->submitShipmentLabel(
                $order,
                $this->sandboxTestRecipient($order),
                $serviceType,
                $weightLb,
                'fedex_sandbox_pdf_retry'
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function submitShipmentLabel(
        Order $order,
        array $recipient,
        string $serviceType,
        float $weightLb,
        string $labelSource,
    ): array {
        $payload = [
            'labelResponseOptions' => 'LABEL',
            'requestedShipment' => [
                'shipper' => [
                    'contact' => [
                        'personName' => config('services.fedex.origin_name', 'Demo Warehouse'),
                        'phoneNumber' => config('services.fedex.origin_phone', '2125550100'),
                    ],
                    'address' => [
                        'streetLines' => array_values(array_filter([
                            config('services.fedex.origin_line1', '350 5th Ave'),
                        ])),
                        'city' => config('services.fedex.origin_city', 'New York'),
                        'stateOrProvinceCode' => config('services.fedex.origin_state', 'NY'),
                        'postalCode' => config('services.fedex.origin_postal_code', '10001'),
                        'countryCode' => config('services.fedex.origin_country', 'US'),
                    ],
                ],
                'recipients' => [[
                    'contact' => [
                        'personName' => $recipient['name'],
                        'phoneNumber' => $recipient['phone'],
                    ],
                    'address' => [
                        'streetLines' => $recipient['street_lines'],
                        'city' => $recipient['city'],
                        'stateOrProvinceCode' => $recipient['state'],
                        'postalCode' => $recipient['postal_code'],
                        'countryCode' => $recipient['country'],
                    ],
                ]],
                'shipDatestamp' => now()->format('Y-m-d'),
                'serviceType' => $serviceType,
                'packagingType' => config('services.fedex.packaging_type', 'YOUR_PACKAGING'),
                'pickupType' => 'DROPOFF_AT_FEDEX_LOCATION',
                'shippingChargesPayment' => [
                    'paymentType' => 'SENDER',
                ],
                'labelSpecification' => [
                    'imageType' => config('services.fedex.label_image_type', 'PDF'),
                    'labelStockType' => config('services.fedex.label_stock_type', 'PAPER_4X6'),
                ],
                'requestedPackageLineItems' => [[
                    'weight' => [
                        'units' => 'LB',
                        'value' => $weightLb,
                    ],
                ]],
            ],
            'accountNumber' => [
                'value' => config('services.fedex.account_number'),
            ],
        ];

        $response = Http::withToken($this->auth->accessToken())
            ->acceptJson()
            ->post(rtrim(config('services.fedex.base_url'), '/').'/ship/v1/shipments', $payload);

        if (! $response->successful()) {
            throw new \RuntimeException(
                'FedEx label failed ('.$response->status().'): '.$response->body()
            );
        }

        $json = $response->json();
        $tracking = data_get($json, 'output.transactionShipments.0.masterTrackingNumber')
            ?? data_get($json, 'output.transactionShipments.0.pieceResponses.0.trackingNumber');
        $labelPdf = $this->extractLabelPdf($json);

        if (! $labelPdf) {
            throw new \RuntimeException('FedEx label response did not include a PDF document.');
        }

        return [
            'tracking_number' => $tracking,
            'label_pdf' => $labelPdf,
            'label_source' => $labelSource,
            'fedex_payload' => $json,
            'service_type' => $serviceType,
            'label_stock_type' => config('services.fedex.label_stock_type', 'PAPER_4X6'),
            'packaging_type' => config('services.fedex.packaging_type', 'YOUR_PACKAGING'),
            'recipient_used' => $recipient,
        ];
    }

    private function shouldRetryWithSandboxAddress(\Throwable $e): bool
    {
        if (! str_contains((string) config('services.fedex.base_url'), 'sandbox')) {
            return false;
        }

        $message = $e->getMessage();

        return str_contains($message, 'COUNTRY.POSTALCODEORZIP.INVALID')
            || str_contains($message, 'DESTINATION.COUNTRY.NOTSERVED')
            || str_contains($message, 'STATEORPROVINCECODE.INVALID')
            || str_contains($message, 'RECIPIENT.ADDRESS.INVALID');
    }

    /**
     * @return array<string, mixed>
     */
    private function sandboxTestRecipient(Order $order): array
    {
        return [
            'name' => $order->shipping_name ?: 'Jane Doe',
            'phone' => $order->shipping_phone ?: '2065550100',
            'street_lines' => ['101 Main Street'],
            'city' => 'Seattle',
            'state' => 'WA',
            'postal_code' => '98104',
            'country' => 'US',
        ];
    }

    private function extractLabelPdf(array $response): ?string
    {
        $documents = data_get($response, 'output.transactionShipments.0.pieceResponses.0.packageDocuments', []);

        foreach ($documents as $document) {
            $encoded = data_get($document, 'encodedLabel');
            if (! filled($encoded)) {
                continue;
            }

            $pdf = base64_decode((string) $encoded, true);
            if ($pdf !== false && str_starts_with($pdf, '%PDF')) {
                return $pdf;
            }
        }

        $labelUrl = data_get($documents, '0.url');
        if (filled($labelUrl)) {
            $download = Http::withToken($this->auth->accessToken())->get($labelUrl);
            if ($download->successful() && str_starts_with($download->body(), '%PDF')) {
                return $download->body();
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function recipientForShipment(Order $order): array
    {
        $country = strtoupper((string) ($order->shipping_country ?: 'US'));
        $state = strtoupper(trim((string) $order->shipping_state));
        $postalCode = trim((string) $order->shipping_postal_code);
        $city = trim((string) $order->shipping_city);
        $line1 = trim((string) $order->shipping_line1) ?: '101 Main Street';

        if ($country === 'US') {
            if (strlen($state) !== 2) {
                $state = $this->guessUsStateFromPostalCode($postalCode) ?: 'WA';
            }

            if (! preg_match('/^\d{5}(-\d{4})?$/', $postalCode)) {
                $postalCode = '98104';
            }

            if (strlen($city) < 2) {
                $city = 'Seattle';
            }
        }

        return [
            'name' => $order->shipping_name ?: 'Customer',
            'phone' => $order->shipping_phone ?: '5555555555',
            'street_lines' => array_values(array_filter([
                $line1,
                $order->shipping_line2,
            ])),
            'city' => $city,
            'state' => $state,
            'postal_code' => $postalCode,
            'country' => $country,
        ];
    }

    private function guessUsStateFromPostalCode(string $postalCode): ?string
    {
        $zip = substr(preg_replace('/\D/', '', $postalCode) ?: '', 0, 3);
        if ($zip === '') {
            return null;
        }

        $prefix = (int) $zip;

        return match (true) {
            $prefix >= 350 && $prefix <= 369 => 'AL',
            $prefix >= 995 && $prefix <= 999 => 'AK',
            $prefix >= 850 && $prefix <= 865 => 'AZ',
            $prefix >= 716 && $prefix <= 729 => 'AR',
            $prefix >= 900 && $prefix <= 961 => 'CA',
            $prefix >= 800 && $prefix <= 816 => 'CO',
            $prefix >= 60 && $prefix <= 69 => 'CT',
            $prefix >= 197 && $prefix <= 199 => 'DE',
            $prefix >= 320 && $prefix <= 349 => 'FL',
            $prefix >= 300 && $prefix <= 319 => 'GA',
            $prefix >= 967 && $prefix <= 968 => 'HI',
            $prefix >= 832 && $prefix <= 838 => 'ID',
            $prefix >= 600 && $prefix <= 629 => 'IL',
            $prefix >= 460 && $prefix <= 479 => 'IN',
            $prefix >= 500 && $prefix <= 528 => 'IA',
            $prefix >= 660 && $prefix <= 679 => 'KS',
            $prefix >= 400 && $prefix <= 427 => 'KY',
            $prefix >= 700 && $prefix <= 714 => 'LA',
            $prefix >= 39 && $prefix <= 49 => 'ME',
            $prefix >= 206 && $prefix <= 219 => 'MD',
            $prefix >= 10 && $prefix <= 27 => 'MA',
            $prefix >= 480 && $prefix <= 499 => 'MI',
            $prefix >= 550 && $prefix <= 567 => 'MN',
            $prefix >= 386 && $prefix <= 397 => 'MS',
            $prefix >= 630 && $prefix <= 658 => 'MO',
            $prefix >= 590 && $prefix <= 599 => 'MT',
            $prefix >= 680 && $prefix <= 693 => 'NE',
            $prefix >= 889 && $prefix <= 898 => 'NV',
            $prefix >= 30 && $prefix <= 38 => 'NH',
            $prefix >= 70 && $prefix <= 89 => 'NJ',
            $prefix >= 870 && $prefix <= 884 => 'NM',
            $prefix >= 100 && $prefix <= 149 => 'NY',
            $prefix >= 270 && $prefix <= 289 => 'NC',
            $prefix >= 580 && $prefix <= 588 => 'ND',
            $prefix >= 430 && $prefix <= 459 => 'OH',
            $prefix >= 730 && $prefix <= 749 => 'OK',
            $prefix >= 970 && $prefix <= 979 => 'OR',
            $prefix >= 150 && $prefix <= 196 => 'PA',
            $prefix >= 28 && $prefix <= 29 => 'RI',
            $prefix >= 290 && $prefix <= 299 => 'SC',
            $prefix >= 570 && $prefix <= 577 => 'SD',
            $prefix >= 370 && $prefix <= 385 => 'TN',
            $prefix >= 750 && $prefix <= 799, $prefix >= 885 => 'TX',
            $prefix >= 840 && $prefix <= 847 => 'UT',
            $prefix >= 50 && $prefix <= 59 => 'VT',
            $prefix >= 220 && $prefix <= 246 => 'VA',
            $prefix >= 980 && $prefix <= 994 => 'WA',
            $prefix >= 247 && $prefix <= 268 => 'WV',
            $prefix >= 530 && $prefix <= 549 => 'WI',
            $prefix >= 820 && $prefix <= 831 => 'WY',
            default => null,
        };
    }
}
