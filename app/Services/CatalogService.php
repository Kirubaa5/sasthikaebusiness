<?php

namespace App\Services;

use App\Models\Category;
use App\Models\HomepageBanner;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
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

    public function categories(): array
    {
        return $this->isPreview() ? config('storefront.categories')
            : Category::published()->orderBy('name')->pluck('name', 'slug')->all();
    }

    // Active variants are authoritative, including an explicitly unknown price.
    private function priceExpression(): string
    {
        return 'CASE WHEN EXISTS (SELECT 1 FROM product_variants WHERE product_variants.product_id = products.id AND is_active = 1) THEN (SELECT MIN(price_minor) FROM product_variants WHERE product_variants.product_id = products.id AND is_active = 1) ELSE products.price_minor END';
    }

    private function query(array $filters = []): Builder
    {
        $query = Product::published()->with(['category', 'images', 'variants.inventory', 'attributes']);
        $query->when($filters['category'] ?? null, fn ($q, $value) => $q->whereHas('category', fn ($c) => $c->where('slug', $value)));
        $query->when($filters['q'] ?? null, function ($query, $value) {
            // Bind all values; escape LIKE wildcards so search is literal.
            $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value).'%';
            $query->where(fn ($q) => $q->whereRaw("products.name LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("products.description LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("products.seed_variety LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("products.sku LIKE ? ESCAPE '!'", [$like]));
        });
        foreach (['min_price' => '>=', 'max_price' => '<='] as $field => $operator) {
            if (isset($filters[$field]) && $filters[$field] !== '') {
                $query->whereRaw('('.$this->priceExpression().") $operator ?", [(int) round((float) $filters[$field] * 100)]);
            }
        }
        $query->when(($filters['collection'] ?? '') === 'seasonal', fn ($q) => $q->where('is_seasonal', true));
        $query->when(($filters['collection'] ?? '') === 'featured', fn ($q) => $q->where('is_featured', true));
        return match ($filters['sort'] ?? 'name-asc') {
            'price-asc', 'price-desc' => $query->orderByRaw('('.$this->priceExpression().') IS NULL')->orderByRaw('('.$this->priceExpression().') '.(($filters['sort'] === 'price-asc') ? 'asc' : 'desc'))->orderBy('products.id'),
            'newest' => $query->latest('products.created_at')->orderByDesc('products.id'),
            default => $query->orderBy('products.name', ($filters['sort'] ?? '') === 'name-desc' ? 'desc' : 'asc')->orderBy('products.id'),
        };
    }

    public function products(array $filters = []): Collection|LengthAwarePaginator
    {
        if ($this->isPreview()) {
            return collect(config('storefront.preview_products'))
                ->filter(fn ($p) => empty($filters['category']) || $p['category'] === $filters['category'])
                ->filter(fn ($p) => empty($filters['q']) || mb_stripos($p['name'].' '.$p['description'], $filters['q']) !== false)
                ->filter(fn ($p) => !isset($filters['min_price']) && !isset($filters['max_price']) && empty($filters['collection']))
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE, ($filters['sort'] ?? '') === 'name-desc')->values();
        }
        return $this->query($filters)->paginate(12)->withQueryString()->through(fn (Product $p) => $this->productData($p));
    }

    public function selection(string $type, int $limit = 4): Collection
    {
        if ($this->isPreview()) {
            return $type === 'featured' ? $this->products()->take($limit) : collect();
        }
        return $this->query(['collection' => $type])->limit($limit)->get()->map(fn ($p) => $this->productData($p));
    }

    public function banners(): Collection
    {
        return $this->isPreview() ? collect() : HomepageBanner::where('is_active', true)->orderBy('position')->orderBy('id')->get();
    }

    public function product(string $slug): ?array
    {
        if ($this->isPreview()) {
            return collect(config('storefront.preview_products'))->firstWhere('slug', $slug);
        }
        $product = $this->query()->where('products.slug', $slug)->first();
        return $product ? $this->productData($product) : null;
    }

    public function related(array $product): Collection
    {
        if ($this->isPreview()) {
            return $this->products(['category' => $product['category']])->where('slug', '!=', $product['slug'])->take(4);
        }
        return $this->query(['category' => $product['category']])->where('products.slug', '!=', $product['slug'])->limit(4)->get()->map(fn ($p) => $this->productData($p));
    }

    public function posts(): Collection
    {
        return $this->isPreview() ? collect() : Post::published()->with(['author', 'category', 'tags'])->latest('published_at')->limit(3)->get();
    }

    private function productData(Product $product): array
    {
        $variants = $product->variants->where('is_active', true)->values();
        $stock = $variants->isEmpty() || $variants->contains(fn ($v) => $v->inventory === null) ? null : (int) $variants->sum(fn ($v) => $v->inventory->quantity);
        return [
            'slug' => $product->slug, 'name' => $product->name,
            'category' => $product->category->slug, 'category_name' => $product->category->name,
            'image' => $product->images->first()?->path ?: $product->image,
            'weight' => $product->weight, 'description' => $product->description,
            'price_minor' => $variants->isNotEmpty() ? $variants->min('price_minor') : $product->price_minor,
            'stock' => $stock, 'variants' => $variants, 'images' => $product->images,
            'attributes' => $product->attributes, 'sku' => $product->sku,
            'seed_variety' => $product->seed_variety, 'seed_quantity' => $product->seed_quantity,
            'growing_season' => $product->growing_season, 'germination_info' => $product->germination_info,
            'sowing_instructions' => $product->sowing_instructions, 'cultivation_details' => $product->cultivation_details,
        ];
    }
}
