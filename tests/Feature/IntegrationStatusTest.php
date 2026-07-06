<?php

use App\Models\Product;

it('reports integration and catalog status', function () {
    Product::factory()->count(3)->create();

    $this->getJson('/api/integrations/status')
        ->assertOk()
        ->assertJsonPath('data.demo_mode', true)
        ->assertJsonPath('data.catalog.active_products', 3)
        ->assertJsonStructure([
            'data' => [
                'stripe' => ['configured', 'mode'],
                'fedex' => ['configured', 'mode'],
            ],
        ]);
});
