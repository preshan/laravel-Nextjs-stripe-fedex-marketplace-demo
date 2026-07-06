<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = fake()->words(3, true);

        return [
            'name' => ucfirst($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'designer' => fake()->name(),
            'category' => 'Dresses',
            'description' => fake()->sentence(),
            'image_url' => 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?w=800',
            'price_cents' => 4500,
            'currency' => 'USD',
            'weight_oz' => 16,
            'stock' => 10,
            'is_active' => true,
        ];
    }
}
