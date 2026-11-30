<?php

namespace App\Http\Controllers\Admin;

use App\Models\{BlogCategory, BlogTag, BusinessSetting, Category, ContactSubmission, HomepageBanner, Inventory, NewsletterSubscription, Post, Product, ProductAttribute, ProductImage, ProductVariant, User};
use App\Services\BusinessSettings;
use Illuminate\Database\Eloquent\Model;

/** Explicit resource/field allowlist shared by forms and validation; never resolves HTTP class names. */
class Resources
{
    public static function all(): array
    {
        return [
            'products' => ['model' => Product::class, 'label' => 'Products', 'fields' => [
                'name' => ['text', 'Name', true], 'slug' => ['slug', 'Slug', true],
                'category_id' => ['select', 'Category', true, Category::class],
                'sku' => ['text', 'SKU'], 'weight' => ['text', 'Legacy weight'],
                'price_minor' => ['integer', 'Legacy price (minor units, e.g. paise)'],
                'seed_variety' => ['text', 'Seed variety'], 'seed_quantity' => ['integer', 'Seed quantity'],
                'growing_season' => ['text', 'Growing season'],
                'description' => ['richtext', 'Description'], 'germination_info' => ['richtext', 'Germination information'],
                'sowing_instructions' => ['richtext', 'Sowing instructions'], 'cultivation_details' => ['richtext', 'Cultivation details'],
                'is_published' => ['checkbox', 'Published'], 'is_featured' => ['checkbox', 'Featured'], 'is_seasonal' => ['checkbox', 'Seasonal'],
            ], 'image' => 'image'],
            'categories' => ['model' => Category::class, 'label' => 'Product categories', 'fields' => [
                'name' => ['text', 'Name', true], 'slug' => ['slug', 'Slug', true], 'is_published' => ['checkbox', 'Published'],
            ]],
            'variants' => ['model' => ProductVariant::class, 'label' => 'Product variants', 'fields' => [
                'product_id' => ['select', 'Product', true, Product::class], 'name' => ['text', 'Name', true],
                'sku' => ['text', 'SKU', true], 'weight' => ['text', 'Weight'], 'seed_quantity' => ['integer', 'Seed quantity'],
                'price_minor' => ['integer', 'Price (minor units, e.g. paise)'], 'is_active' => ['checkbox', 'Active'],
            ]],
            'inventory' => ['model' => Inventory::class, 'label' => 'Variant inventory', 'fields' => [
                'product_variant_id' => ['select', 'Variant', true, ProductVariant::class], 'quantity' => ['integer', 'Quantity in stock', true],
            ]],
            'images' => ['model' => ProductImage::class, 'label' => 'Product gallery images', 'fields' => [
                'product_id' => ['select', 'Product', true, Product::class], 'alt' => ['text', 'Alternative text'], 'position' => ['integer', 'Position', true],
            ], 'image' => 'path', 'image_required' => true],
            'attributes' => ['model' => ProductAttribute::class, 'label' => 'Product attributes', 'fields' => [
                'product_id' => ['select', 'Product', true, Product::class], 'name' => ['text', 'Name', true], 'value' => ['textarea', 'Value', true],
            ]],
            'posts' => ['model' => Post::class, 'label' => 'Journal posts', 'fields' => [
                'title' => ['text', 'Title', true], 'slug' => ['slug', 'Slug', true], 'excerpt' => ['textarea', 'Excerpt'],
                'body' => ['richtext', 'Body', true], 'author_id' => ['select', 'Author', false, User::class],
                'blog_category_id' => ['select', 'Blog category', false, BlogCategory::class],
                'tags' => ['multiple', 'Tags', false, BlogTag::class],
                'seo_title' => ['text', 'SEO title'], 'seo_description' => ['textarea', 'SEO description'],
                'is_published' => ['checkbox', 'Published'], 'published_at' => ['datetime-local', 'Publish date/time (application timezone)'],
            ], 'image' => 'featured_image'],
            'blog-categories' => ['model' => BlogCategory::class, 'label' => 'Blog categories', 'fields' => ['name' => ['text', 'Name', true], 'slug' => ['slug', 'Slug', true]]],
            'tags' => ['model' => BlogTag::class, 'label' => 'Blog tags', 'fields' => ['name' => ['text', 'Name', true], 'slug' => ['slug', 'Slug', true]]],
            'banners' => ['model' => HomepageBanner::class, 'label' => 'Homepage banners', 'fields' => [
                'title' => ['text', 'Title', true], 'subtitle' => ['textarea', 'Subtitle'], 'link_url' => ['url', 'Link URL'],
                'position' => ['integer', 'Position', true], 'is_active' => ['checkbox', 'Active'],
            ], 'image' => 'image'],
            'settings' => ['model' => BusinessSetting::class, 'label' => 'Business settings', 'business' => true, 'fields' => [
                'key' => ['choices', 'Public setting', true, array_combine(BusinessSettings::PUBLIC_KEYS, BusinessSettings::PUBLIC_KEYS)],
                'value' => ['textarea', 'Value (about and policy fields allow safe HTML)'],
            ]],
            'contacts' => ['model' => ContactSubmission::class, 'label' => 'Contact submissions', 'business' => true, 'no_create' => true, 'fields' => [
                'name' => ['readonly', 'Name'], 'email' => ['readonly', 'Email'], 'message' => ['readonly', 'Message'],
                'status' => ['choices', 'Status', true, ['new' => 'New', 'in_progress' => 'In progress', 'resolved' => 'Resolved']],
            ]],
            'newsletter' => ['model' => NewsletterSubscription::class, 'label' => 'Newsletter subscriptions', 'business' => true, 'no_create' => true, 'no_edit' => true, 'fields' => [
                'email' => ['readonly', 'Email'], 'subscribed_at' => ['readonly', 'Subscribed at'],
            ]],
        ];
    }

    public static function get(string $resource): array
    {
        $definition = self::all()[$resource] ?? null;
        abort_unless($definition, 404);
        return $definition;
    }

    public static function ability(array $definition): string
    {
        return ($definition['business'] ?? false) ? 'manage-business' : 'manage-content';
    }

    public static function record(array $definition, int|string $id): Model
    {
        return $definition['model']::query()->findOrFail($id);
    }

    public static function options(array $definition): array
    {
        $options = [];
        foreach ($definition['fields'] as $name => $field) {
            if (in_array($field[0], ['select', 'multiple'], true)) {
                $options[$name] = $field[3]::query()->orderBy('id')->get()->mapWithKeys(fn (Model $row): array => [
                    $row->getKey() => '#'.$row->getKey().' '.($row->name ?? $row->title ?? $row->email).($row instanceof ProductVariant ? ' ('.$row->sku.')' : ''),
                ])->all();
            } elseif ($field[0] === 'choices') {
                $options[$name] = $field[3];
            }
        }
        return $options;
    }
}
