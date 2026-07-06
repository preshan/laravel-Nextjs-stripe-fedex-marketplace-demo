<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'access_token',
        'customer_id',
        'status',
        'payment_status',
        'currency',
        'subtotal_cents',
        'shipping_cents',
        'total_cents',
        'settlement_rate',
        'settlement_currency',
        'settlement_total_cents',
        'stripe_checkout_session_id',
        'stripe_payment_intent_id',
        'stripe_payload',
        'shipping_name',
        'shipping_email',
        'shipping_phone',
        'shipping_line1',
        'shipping_line2',
        'shipping_city',
        'shipping_state',
        'shipping_postal_code',
        'shipping_country',
        'shipping_service',
        'shipping_zone',
        'package_weight_oz',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'stripe_payload' => 'array',
            'settlement_rate' => 'float',
            'package_weight_oz' => 'float',
            'paid_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function shippingLabel(): HasOne
    {
        return $this->hasOne(ShippingLabel::class);
    }

    public function formattedTotal(): string
    {
        return strtoupper($this->currency).' '.number_format($this->total_cents / 100, 2);
    }

    public function formattedSettlement(): string
    {
        return strtoupper($this->settlement_currency).' '.number_format($this->settlement_total_cents / 100, 2);
    }

    public function shippingAddressLines(): array
    {
        return array_values(array_filter([
            $this->shipping_name,
            $this->shipping_line1,
            $this->shipping_line2,
            trim(implode(', ', array_filter([
                $this->shipping_city,
                $this->shipping_state,
                $this->shipping_postal_code,
            ]))),
            $this->shipping_country,
        ]));
    }
}
