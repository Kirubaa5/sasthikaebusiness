<?php

namespace App\Models;

use App\Models\Concerns\SanitizesRichText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Post extends Model
{
    use SanitizesRichText;

    protected $fillable = ['slug', 'title', 'excerpt', 'body', 'is_published', 'published_at', 'author_id', 'blog_category_id', 'featured_image', 'seo_title', 'seo_description'];

    protected function richTextFields(): array
    {
        return ['body'];
    }

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'published_at' => 'datetime'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(BlogTag::class, 'post_tag', 'post_id', 'blog_tag_id');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
