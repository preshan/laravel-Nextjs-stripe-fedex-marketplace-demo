<?php

use App\Models\Product;

it('lists active products', function () {
    Product::factory()->count(2)->create();
    Product::factory()->create(['is_active' => false]);

    $this->getJson('/api/products')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('filters products by search query', function () {
    Product::factory()->create(['name' => 'Gold Hoops', 'designer' => 'Ileke']);
    Product::factory()->create(['name' => 'Evening Gown']);

    $this->getJson('/api/products?q=Gold')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Gold Hoops');
});

it('shows a product by slug', function () {
    $product = Product::factory()->create(['slug' => 'test-product']);

    $this->getJson('/api/products/test-product')
        ->assertOk()
        ->assertJsonPath('data.slug', 'test-product')
        ->assertJsonPath('data.formatted_price', $product->formattedPrice());
});

it('returns 404 for inactive products', function () {
    Product::factory()->create(['slug' => 'hidden-item', 'is_active' => false]);

    $this->getJson('/api/products/hidden-item')->assertNotFound();
});
