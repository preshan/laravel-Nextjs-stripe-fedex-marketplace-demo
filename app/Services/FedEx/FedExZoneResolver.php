<?php

namespace App\Services\FedEx;

class FedExZoneResolver
{
    public function resolveZone(string $country, string $region): string
    {
        if ($country === 'US') {
            $west = ['CA', 'OR', 'WA', 'NV', 'AZ', 'HI', 'AK'];
            $east = ['NY', 'NJ', 'MA', 'PA', 'CT', 'MD', 'DC', 'VA', 'FL', 'GA', 'NC', 'SC'];

            return match (true) {
                in_array($region, $west, true) => 'US-WEST',
                in_array($region, $east, true) => 'US-EAST',
                default => 'US-CENTRAL',
            };
        }

        return match ($country) {
            'CA', 'MX' => 'NORTH-AMERICA',
            'GB', 'FR', 'DE', 'IT', 'ES', 'NL', 'IE' => 'EUROPE',
            'NG', 'GH', 'KE', 'ZA' => 'AFRICA',
            default => 'INTERNATIONAL',
        };
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function zoneRates(string $zone, float $weightOz): array
    {
        $base = match ($zone) {
            'US-EAST' => 950,
            'US-WEST' => 1150,
            'US-CENTRAL' => 1000,
            'NORTH-AMERICA' => 2200,
            'EUROPE' => 3800,
            'AFRICA' => 4200,
            default => 4500,
        };

        $weightFactor = max(1, (int) ceil($weightOz / 16));

        return [
            [
                'service' => 'FedEx Ground',
                'service_code' => 'FEDEX_GROUND',
                'amount_cents' => $base * $weightFactor,
                'eta_days' => '3-5',
            ],
            [
                'service' => 'FedEx 2Day',
                'service_code' => 'FEDEX_2_DAY',
                'amount_cents' => (int) round($base * 1.6 * $weightFactor),
                'eta_days' => '2',
            ],
            [
                'service' => 'FedEx Standard Overnight',
                'service_code' => 'STANDARD_OVERNIGHT',
                'amount_cents' => (int) round($base * 2.3 * $weightFactor),
                'eta_days' => '1',
            ],
        ];
    }
}
