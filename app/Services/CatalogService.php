<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class CatalogService
{
    public function isPreview(): bool
    {
        return match (config('storefront.catalog_source')) {
            'preview' => true,
            'database' => false,
            default => throw new InvalidArgumentException('CATALOG_SOURCE must be preview or database.'),
        };
    }

    /** @return array<string, string> */
    public function categories(): array
    {
        if ($this->isPreview()) {
            return config('storefront.categories');
        }

        return Category::query()->published()->orderBy('name')->pluck('name', 'slug')->all();
    }

    /** @return Collection<int, array{slug:string,name:string,category:string,image:string,weight:?string,description:?string,price_minor:?int}> */
    public function products(array $filters = []): Collection
    {
        $q = $filters['q'] ?? '';
        $category = $filters['category'] ?? '';
        $sort = $filters['sort'] ?? 'name-asc';

        if ($this->isPreview()) {
            $products = collect(config('storefront.preview_products'));
        } else {
            // Deliberately do not catch database failures or fall back to preview data.
            $products = Product::query()->published()->with('category')->get()
                ->map(fn (Product $product): array => $this->productData($product));
        }

        return $products
            ->filter(fn (array $product): bool => $category === '' || $product['category'] === $category)
            ->filter(fn (array $product): bool => $q === '' || mb_stripos($product['name'].' '.($product['description'] ?? ''), $q) !== false)
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE, $sort === 'name-desc')
            ->values();
    }

    public function product(string $slug): ?array
    {
        if ($this->isPreview()) {
            return collect(config('storefront.preview_products'))->firstWhere('slug', $slug);
        }

        $product = Product::query()->published()->with('category')->where('slug', $slug)->first();

        return $product ? $this->productData($product) : null;
    }

    /** @return Collection<int, array{slug:string,title:string,excerpt:?string,body:string,published_at:?string}> */
    public function posts(): Collection
    {
        if ($this->isPreview()) {
            return collect();
        }

        return Post::query()->published()->latest('published_at')->get()
            ->map(fn (Post $post): array => $this->postData($post));
    }

    public function post(string $slug): ?array
    {
        if ($this->isPreview()) {
            return null;
        }

        $post = Post::query()->published()->where('slug', $slug)->first();

        return $post ? $this->postData($post) : null;
    }

    private function productData(Product $product): array
    {
        return [
            'slug' => $product->slug,
            'name' => $product->name,
            'category' => $product->category->slug,
            'image' => $product->image,
            'weight' => $product->weight,
            'description' => $product->description,
            'price_minor' => $product->price_minor,
        ];
    }

    private function postData(Post $post): array
    {
        return [
            'slug' => $post->slug,
            'title' => $post->title,
            'excerpt' => $post->excerpt,
            'body' => $post->body,
            'published_at' => $post->published_at?->toDateString(),
        ];
    }
}
