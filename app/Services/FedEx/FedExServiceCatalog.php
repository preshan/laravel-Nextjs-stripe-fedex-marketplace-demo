<?php

namespace App\Services\FedEx;

class FedExServiceCatalog
{
    public static function resolveType(?string $service): string
    {
        $map = [
            'FEDEX_GROUND' => 'FEDEX_GROUND',
            'GROUND' => 'FEDEX_GROUND',
            'FedEx Ground' => 'FEDEX_GROUND',
            'USPS Ground Advantage' => 'FEDEX_GROUND',
            'GROUND ADVANTAGE' => 'FEDEX_GROUND',
            'STANDARD_OVERNIGHT' => 'STANDARD_OVERNIGHT',
            'FedEx Standard Overnight' => 'STANDARD_OVERNIGHT',
            'FEDEX_2_DAY' => 'FEDEX_2_DAY',
            'FedEx 2Day' => 'FEDEX_2_DAY',
            'FEDEX_EXPRESS_SAVER' => 'FEDEX_EXPRESS_SAVER',
            'FedEx Express Saver' => 'FEDEX_EXPRESS_SAVER',
        ];

        if ($service && isset($map[$service])) {
            return $map[$service];
        }

        foreach ($map as $key => $value) {
            if ($service && str_contains(strtolower($service), strtolower(str_replace('_', ' ', $key)))) {
                return $value;
            }
        }

        return 'FEDEX_GROUND';
    }

    public static function label(?string $serviceType): string
    {
        return match ($serviceType) {
            'FEDEX_GROUND' => 'FedEx Ground',
            'FEDEX_HOME_DELIVERY' => 'FedEx Home Delivery',
            'STANDARD_OVERNIGHT' => 'FedEx Standard Overnight',
            'PRIORITY_OVERNIGHT' => 'FedEx Priority Overnight',
            'FEDEX_2_DAY' => 'FedEx 2Day',
            'FEDEX_EXPRESS_SAVER' => 'FedEx Express Saver',
            'INTERNATIONAL_ECONOMY' => 'FedEx International Economy',
            'INTERNATIONAL_PRIORITY' => 'FedEx International Priority',
            default => str_replace('_', ' ', (string) $serviceType),
        };
    }
}
