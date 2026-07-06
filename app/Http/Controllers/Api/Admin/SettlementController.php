<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class SettlementController extends Controller
{
    public function index()
    {
        $byCurrency = Order::query()
            ->where('payment_status', 'paid')
            ->select([
                'currency',
                DB::raw('COUNT(*) as orders_count'),
                DB::raw('SUM(total_cents) as gross_cents'),
                DB::raw('SUM(settlement_total_cents) as settlement_cents'),
                DB::raw('AVG(settlement_rate) as avg_rate'),
            ])
            ->groupBy('currency')
            ->orderBy('currency')
            ->get()
            ->map(fn ($row) => [
                'currency' => $row->currency,
                'orders_count' => (int) $row->orders_count,
                'gross_cents' => (int) $row->gross_cents,
                'gross' => round(((int) $row->gross_cents) / 100, 2),
                'settlement_cents' => (int) $row->settlement_cents,
                'settlement' => round(((int) $row->settlement_cents) / 100, 2),
                'settlement_currency' => config('services.settlement.currency', 'USD'),
                'avg_rate' => round((float) $row->avg_rate, 6),
            ]);

        $totals = [
            'paid_orders' => Order::query()->where('payment_status', 'paid')->count(),
            'settlement_currency' => config('services.settlement.currency', 'USD'),
            'settlement_total_cents' => (int) Order::query()->where('payment_status', 'paid')->sum('settlement_total_cents'),
        ];
        $totals['settlement_total'] = round($totals['settlement_total_cents'] / 100, 2);

        return response()->json([
            'data' => [
                'by_currency' => $byCurrency,
                'totals' => $totals,
                'note' => 'Settlement converts order currency into a single payout currency to surface multi-currency inconsistencies.',
            ],
        ]);
    }
}
