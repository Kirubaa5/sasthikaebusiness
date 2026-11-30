<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Only the supplied/verified configuration is imported. Never publish or overwrite existing rows.
        foreach (config('storefront.categories', []) as $slug => $name) {
            Category::query()->firstOrCreate(['slug' => $slug], ['name' => $name, 'is_published' => false]);
        }
        foreach (config('storefront.preview_products', []) as $item) {
            $category = Category::query()->where('slug', $item['category'])->first();
            if (!$category) { continue; }
            Product::query()->firstOrCreate(['slug' => $item['slug']], [
                'category_id' => $category->id, 'name' => $item['name'], 'image' => $item['image'],
                'weight' => $item['weight'] ?? null, 'description' => $item['description'] ?? null,
                'price_minor' => null, 'is_published' => false,
            ]);
        }
    }
}
