<?php

namespace App\Services;

/**
 * Settlement conversion for multi-currency marketplace payouts.
 * Rates are demo FX snapshots; replace with a live FX provider in production.
 */
class SettlementService
{
    /** Rates expressed as units of settlement currency per 1 unit of order currency. */
    private const RATES_TO_USD = [
        'USD' => 1.0,
        'GBP' => 1.27,
        'EUR' => 1.08,
        'NGN' => 0.00065,
        'GHS' => 0.065,
        'CAD' => 0.73,
    ];

    public function settle(int $amountCents, string $fromCurrency, ?string $toCurrency = null): array
    {
        $from = strtoupper($fromCurrency);
        $to = strtoupper($toCurrency ?: config('services.settlement.currency', 'USD'));

        $fromRate = self::RATES_TO_USD[$from] ?? 1.0;
        $toRate = self::RATES_TO_USD[$to] ?? 1.0;

        $usdCents = (int) round($amountCents * $fromRate);
        $settledCents = (int) round($usdCents / $toRate);
        $rate = $fromRate / $toRate;

        return [
            'settlement_currency' => $to,
            'settlement_rate' => round($rate, 6),
            'settlement_total_cents' => $settledCents,
        ];
    }
}
