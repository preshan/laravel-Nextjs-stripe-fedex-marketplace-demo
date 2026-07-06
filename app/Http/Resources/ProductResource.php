<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'designer' => $this->designer,
            'category' => $this->category,
            'description' => $this->description,
            'image_url' => $this->image_url,
            'price_cents' => $this->price_cents,
            'price' => round($this->price_cents / 100, 2),
            'currency' => $this->currency,
            'weight_oz' => $this->weight_oz,
            'stock' => $this->stock,
            'formatted_price' => $this->formattedPrice(),
        ];
    }
}
