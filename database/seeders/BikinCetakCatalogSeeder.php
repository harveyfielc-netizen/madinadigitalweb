<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class BikinCetakCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/bikincetak_catalog.json');
        $products = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        $activeSlugs = [];
        foreach ($products as $data) {
            $activeSlugs[] = $data['slug'];
            $existing = Product::where('slug', $data['slug'])->first();
            $imageUrl = ($existing && $existing->image_url && !str_starts_with($existing->image_url, '/images/products/'))
                ? $existing->image_url
                : ($data['image_url'] ?? null);

            Product::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'category' => $data['category'],
                    'name' => $data['name'],
                    'image_url' => $imageUrl,
                    'short_description' => $data['short_description'],
                    'description' => $data['description'],
                    'price' => (int) $data['price'],
                    'unit' => $data['unit'],
                    'lead_time_days' => (int) $data['lead_time_days'],
                    'price_tiers' => null,
                    'price_on_request' => (bool) $data['price_on_request'],
                    'product_options' => $data['product_options'],
                    'is_active' => (bool) $data['is_active'],
                    'is_featured' => (bool) $data['is_featured'],
                ]
            );
        }

        // Nonaktifkan produk dummy/lama yang tidak ada di katalog utama agar tidak duplikat.
        Product::whereNotIn('slug', $activeSlugs)->update(['is_active' => false]);
    }
}
