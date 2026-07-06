<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'order_number' => 'ORD-'.strtoupper(Str::random(8)),
            'access_token' => Str::random(40),
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'currency' => 'USD',
            'subtotal_cents' => 4500,
            'shipping_cents' => 1500,
            'total_cents' => 6000,
            'settlement_rate' => 1,
            'settlement_currency' => 'USD',
            'settlement_total_cents' => 6000,
            'shipping_name' => fake()->name(),
            'shipping_email' => fake()->safeEmail(),
            'shipping_phone' => fake()->phoneNumber(),
            'shipping_line1' => '101 Main Street',
            'shipping_city' => 'Seattle',
            'shipping_state' => 'WA',
            'shipping_postal_code' => '98104',
            'shipping_country' => 'US',
            'shipping_service' => 'FEDEX_GROUND',
            'shipping_zone' => 'US-WEST',
            'package_weight_oz' => 16,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'status' => 'paid',
            'payment_status' => 'paid',
            'paid_at' => now(),
        ]);
    }
}
