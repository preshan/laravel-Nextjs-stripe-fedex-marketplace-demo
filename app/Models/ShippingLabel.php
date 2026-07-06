<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ShippingLabel extends Model
{
    protected $fillable = [
        'order_id',
        'carrier',
        'service',
        'tracking_number',
        'label_format',
        'label_source',
        'label_path',
        'postage_cents',
        'currency',
        'carrier_payload',
        'is_demo',
        'printed_at',
    ];

    protected function casts(): array
    {
        return [
            'carrier_payload' => 'array',
            'is_demo' => 'boolean',
            'printed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function labelUrl(): ?string
    {
        if (! $this->label_path) {
            return null;
        }

        return Storage::disk('public')->url($this->label_path);
    }
}
