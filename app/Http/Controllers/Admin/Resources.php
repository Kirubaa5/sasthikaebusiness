<?php

namespace App\Http\Controllers\Admin;

use App\Models\{BlogCategory, BlogTag, BusinessSetting, Category, ContactSubmission, HomepageBanner, Inventory, NewsletterSubscription, Post, Product, ProductAttribute, ProductImage, ProductVariant, User, Order, Payment, Shipment, Refund, InventoryTransaction, AdminActivityLog, ShippingZone, Coupon};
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
            'orders' => ['model' => Order::class, 'label' => 'Orders', 'business' => true, 'no_create' => true, 'no_edit' => true, 'fields' => [
                'order_number' => ['readonly', 'Order Number'], 'user_id' => ['select', 'Customer', true, User::class],
                'status' => ['choices', 'Status', true, ['pending' => 'Pending', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled']],
                'payment_method' => ['readonly', 'Payment Method'], 'payment_status' => ['readonly', 'Payment Status'],
                'total_amount_minor' => ['readonly', 'Total (Paise)'],
            ]],
            'payments' => ['model' => Payment::class, 'label' => 'Payments', 'business' => true, 'no_create' => true, 'no_edit' => true, 'fields' => [
                'order_id' => ['select', 'Order', true, Order::class], 'razorpay_order_id' => ['readonly', 'Razorpay Order ID'],
                'razorpay_payment_id' => ['readonly', 'Razorpay Payment ID'], 'amount_minor' => ['readonly', 'Amount (Paise)'],
                'status' => ['readonly', 'Status'], 'method' => ['readonly', 'Method'],
            ]],
            'shipments' => ['model' => Shipment::class, 'label' => 'Shipments', 'business' => true, 'no_create' => false, 'fields' => [
                'order_id' => ['select', 'Order', true, Order::class], 'courier_name' => ['text', 'Courier Name', true],
                'tracking_number' => ['text', 'Tracking Number', true], 'tracking_url' => ['url', 'Tracking URL'],
                'dispatched_at' => ['datetime-local', 'Dispatched At'], 'delivered_at' => ['datetime-local', 'Delivered At'],
            ]],
            'refunds' => ['model' => Refund::class, 'label' => 'Refunds', 'business' => true, 'no_create' => false, 'fields' => [
                'order_id' => ['select', 'Order', true, Order::class], 'amount_minor' => ['integer', 'Amount (Paise)', true],
                'reason' => ['textarea', 'Reason'], 'status' => ['choices', 'Status', true, ['pending' => 'Pending', 'processed' => 'Processed', 'failed' => 'Failed']],
            ]],
            'inventory-logs' => ['model' => InventoryTransaction::class, 'label' => 'Inventory Transactions', 'business' => true, 'no_create' => true, 'no_edit' => true, 'fields' => [
                'product_variant_id' => ['select', 'Variant', true, ProductVariant::class], 'type' => ['readonly', 'Type'],
                'quantity_delta' => ['readonly', 'Delta'], 'previous_quantity' => ['readonly', 'Previous Qty'], 'new_quantity' => ['readonly', 'New Qty'],
            ]],
            'admin-logs' => ['model' => AdminActivityLog::class, 'label' => 'Admin Activity Logs', 'business' => true, 'no_create' => true, 'no_edit' => true, 'fields' => [
                'user_id' => ['select', 'Admin User', true, User::class], 'action' => ['readonly', 'Action'],
                'description' => ['readonly', 'Description'], 'ip_address' => ['readonly', 'IP Address'],
            ]],
            'customers' => ['model' => User::class, 'label' => 'Customers', 'business' => true, 'no_create' => true, 'fields' => [
                'name' => ['text', 'Name', true], 'email' => ['text', 'Email', true], 'role' => ['choices', 'Role', true, ['customer' => 'Customer', 'editor' => 'Editor', 'admin' => 'Admin']],
                'phone' => ['text', 'Phone'],
            ]],
            'coupons' => ['model' => Coupon::class, 'label' => 'Coupons', 'business' => true, 'fields' => [
                'code' => ['text', 'Code', true], 'discount_type' => ['choices', 'Discount Type', true, ['percentage' => 'Percentage', 'fixed' => 'Fixed Amount']],
                'discount_value' => ['integer', 'Discount Value', true], 'min_order_amount_minor' => ['integer', 'Min Order Amount (Paise)'],
                'expires_at' => ['datetime-local', 'Expires At'], 'is_active' => ['checkbox', 'Active'],
            ]],
            'shipping-zones' => ['model' => ShippingZone::class, 'label' => 'Shipping Zones', 'business' => true, 'fields' => [
                'name' => ['text', 'Zone Name', true], 'base_rate_minor' => ['integer', 'Base Rate (Paise)', true],
                'free_shipping_threshold_minor' => ['integer', 'Free Shipping Threshold (Paise)'], 'is_active' => ['checkbox', 'Active'],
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
                    $row->getKey() => '#'.$row->getKey().' '.($row->name ?? $row->title ?? $row->email ?? $row->order_number ?? $row->sku).($row instanceof ProductVariant ? ' ('.$row->sku.')' : ''),
                ])->all();
            } elseif ($field[0] === 'choices') {
                $options[$name] = $field[3];
            }
        }
        return $options;
    }
}
