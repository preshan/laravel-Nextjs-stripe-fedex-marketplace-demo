<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'name' => 'Ankara Couture Wrap Dress',
                'designer' => 'Adaeze Atelier',
                'category' => 'Dresses',
                'description' => 'Hand-cut Ankara wrap dress with tailored waist and flowing hem. Made-to-order Afro-fashion for evening and events.',
                'image_url' => 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?w=800&q=80',
                'price_cents' => 18900,
                'currency' => 'USD',
                'weight_oz' => 18,
            ],
            [
                'name' => 'Kente Statement Blazer',
                'designer' => 'Nana Mensah Studio',
                'category' => 'Outerwear',
                'description' => 'Structured blazer with authentic Kente panels and modern silhouette. Designer-verified piece.',
                'image_url' => 'https://images.unsplash.com/photo-1591047139829-d91aecb6caea?w=800&q=80',
                'price_cents' => 24500,
                'currency' => 'USD',
                'weight_oz' => 24,
            ],
            [
                'name' => 'Lagos Streetwear Hoodie',
                'designer' => 'AfroThread Collective',
                'category' => 'Streetwear',
                'description' => 'Heavyweight cotton hoodie with embroidered crest. Everyday luxury from verified creatives.',
                'image_url' => 'https://images.unsplash.com/photo-1556821840-3a63f95609a7?w=800&q=80',
                'price_cents' => 9800,
                'currency' => 'USD',
                'weight_oz' => 20,
            ],
            [
                'name' => 'Bespoke Agbada Set',
                'designer' => 'Royal Loom House',
                'category' => 'Traditional',
                'description' => 'Three-piece Agbada with custom embroidery. Book a style session for measurements.',
                'image_url' => 'https://images.unsplash.com/photo-1507679799987-c73779587ccf?w=800&q=80',
                'price_cents' => 42000,
                'currency' => 'USD',
                'weight_oz' => 36,
            ],
            [
                'name' => 'Accra Linen Co-ord',
                'designer' => 'Sika Form',
                'category' => 'Sets',
                'description' => 'Breathable linen co-ord in warm earth tones. Perfect for travel and warm climates.',
                'image_url' => 'https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?w=800&q=80',
                'price_cents' => 15600,
                'currency' => 'USD',
                'weight_oz' => 16,
            ],
            [
                'name' => 'London Edit Midi Skirt',
                'designer' => 'Kemi & Co',
                'category' => 'Bottoms',
                'description' => 'Pleated midi with wax-print lining. Ships from UK atelier — multi-currency settlement demo.',
                'image_url' => 'https://images.unsplash.com/photo-1583496661160-fb5886a0aaaa?w=800&q=80',
                'price_cents' => 12900,
                'currency' => 'GBP',
                'weight_oz' => 14,
            ],
            [
                'name' => 'Abuja Evening Gown',
                'designer' => 'Zuri Night',
                'category' => 'Dresses',
                'description' => 'Floor-length gown with hand-beaded neckline. Transparent shipping and secure payment.',
                'image_url' => 'https://images.unsplash.com/photo-1566174053879-31528523f8ae?w=800&q=80',
                'price_cents' => 38500000,
                'currency' => 'NGN',
                'weight_oz' => 28,
            ],
            [
                'name' => 'Minimal Gold Hoops',
                'designer' => 'Ileke Jewelry',
                'category' => 'Accessories',
                'description' => 'Lightweight gold-tone hoops inspired by West African craftsmanship.',
                'image_url' => 'https://images.unsplash.com/photo-1535632066927-ab7c9ab60908?w=800&q=80',
                'price_cents' => 4500,
                'currency' => 'USD',
                'weight_oz' => 4,
            ],
        ];

        foreach ($products as $product) {
            Product::query()->updateOrCreate(
                ['slug' => Str::slug($product['name'])],
                [
                    ...$product,
                    'slug' => Str::slug($product['name']),
                    'stock' => 25,
                    'is_active' => true,
                ]
            );
        }
    }
}
