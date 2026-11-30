<?php

namespace App\Models;

use App\Models\Concerns\SanitizesRichText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use SanitizesRichText;

    protected $fillable = ['category_id', 'slug', 'name', 'image', 'weight', 'description', 'price_minor', 'is_published', 'seed_variety', 'seed_quantity', 'sku', 'growing_season', 'germination_info', 'sowing_instructions', 'cultivation_details', 'is_featured', 'is_seasonal'];

    protected function richTextFields(): array
    {
        return ['description', 'germination_info', 'sowing_instructions', 'cultivation_details'];
    }

    protected function casts(): array
    {
        return ['price_minor' => 'integer', 'seed_quantity' => 'integer', 'is_published' => 'boolean', 'is_featured' => 'boolean', 'is_seasonal' => 'boolean'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->whereHas('category', fn (Builder $category) => $category->published());
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position')->orderBy('id');
    }

    public function attributes(): HasMany
    {
        return $this->hasMany(ProductAttribute::class);
    }

    public function effectivePriceMinor(): ?int
    {
        $active = $this->variants->where('is_active', true);
        // Unknown variant prices never fall back to the legacy product price.
        return $active->isEmpty() ? $this->price_minor : $active->whereNotNull('price_minor')->min('price_minor');
    }

    public function stockQuantity(): ?int
    {
        $active = $this->variants->where('is_active', true);
        return $active->isEmpty() ? null : $active->sum(fn (ProductVariant $variant): int => $variant->inventory?->quantity ?? 0);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
