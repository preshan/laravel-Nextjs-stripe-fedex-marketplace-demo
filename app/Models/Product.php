<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'designer',
        'category',
        'description',
        'image_url',
        'price_cents',
        'currency',
        'weight_oz',
        'stock',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'weight_oz' => 'float',
            'stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function formattedPrice(): string
    {
        return strtoupper($this->currency).' '.number_format($this->price_cents / 100, 2);
    }
}
