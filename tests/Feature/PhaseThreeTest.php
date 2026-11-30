<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\CustomerAddress;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseThreeTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['storefront.catalog_source' => 'database']);
    }

    public function test_guest_browsing_and_cart_persistence(): void
    {
        $category = Category::query()->create(['name' => 'Millets', 'slug' => 'millets', 'is_published' => true]);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Red Millet',
            'slug' => 'red-millet',
            'image' => 'media/red-millet.webp',
            'is_published' => true,
        ]);
        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'name' => '250g Pack',
            'sku' => 'RED-250',
            'price_minor' => 15000, // ₹150.00
            'is_active' => true,
        ]);
        Inventory::query()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 50,
        ]);

        $response = $this->post(route('cart.add'), [
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $response->assertRedirect(route('cart'));

        $cartResponse = $this->get(route('cart'));
        $cartResponse->assertOk();
        $cartResponse->assertSee('Red Millet');
        $cartResponse->assertSee('INR 300.00'); // 150 * 2
    }

    public function test_google_oauth_callback_authentication_and_cart_sync(): void
    {
        $category = Category::query()->create(['name' => 'Seeds', 'slug' => 'seeds', 'is_published' => true]);
        $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Canary Seed', 'slug' => 'canary-seed', 'image' => 'media/canary-seed.webp', 'is_published' => true]);
        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'name' => '500g',
            'sku' => 'CAN-500',
            'price_minor' => 25000,
            'is_active' => true,
        ]);
        Inventory::query()->create(['product_variant_id' => $variant->id, 'quantity' => 10]);

        // Add to guest cart
        $this->post(route('cart.add'), ['product_variant_id' => $variant->id, 'quantity' => 1]);

        // Simulate Google OAuth callback
        $response = $this->get(route('auth.google.callback', [
            'code' => 'test-auth-code',
            'test_email' => 'customer@sasthika.test',
            'test_name' => 'Sasthika Customer',
            'test_google_id' => 'g-999888',
        ]));

        $response->assertRedirect(route('account'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'customer@sasthika.test')->first();
        $this->assertNotNull($user->google_id);

        // Verify guest cart merged to authenticated user cart
        $cartResponse = $this->get(route('cart'));
        $cartResponse->assertOk();
        $cartResponse->assertSee('Canary Seed');
    }

    public function test_out_of_stock_validation(): void
    {
        $category = Category::query()->create(['name' => 'Seeds', 'slug' => 'seeds', 'is_published' => true]);
        $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Niger Seed', 'slug' => 'niger-seed', 'image' => 'media/niger-seed.webp', 'is_published' => true]);
        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'name' => '250g',
            'sku' => 'NIG-250',
            'price_minor' => 12000,
            'is_active' => true,
        ]);
        Inventory::query()->create(['product_variant_id' => $variant->id, 'quantity' => 5]);

        $response = $this->withHeaders(['Accept' => 'application/json'])->post(route('cart.add'), [
            'product_variant_id' => $variant->id,
            'quantity' => 10,
        ]);

        $response->assertStatus(422);
    }

    public function test_server_side_authoritative_pricing(): void
    {
        $category = Category::query()->create(['name' => 'Seeds', 'slug' => 'seeds', 'is_published' => true]);
        $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Mixed Seeds', 'slug' => 'mixed-seeds', 'image' => 'media/mixed-seeds.webp', 'is_published' => true]);
        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'name' => '500g',
            'sku' => 'MIX-500',
            'price_minor' => 50000, // ₹500 authoritative price
            'is_active' => true,
        ]);
        Inventory::query()->create(['product_variant_id' => $variant->id, 'quantity' => 20]);

        $user = User::query()->create([
            'name' => 'Buyer',
            'email' => 'buyer@sasthika.test',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $this->actingAs($user);
        $this->post(route('cart.add'), ['product_variant_id' => $variant->id, 'quantity' => 1]);

        $response = $this->get(route('checkout'));
        $response->assertOk();
        // Server computes subtotal 500.00
        $response->assertSee('INR 500.00');
    }

    public function test_unauthorized_account_access_protection(): void
    {
        $user1 = User::query()->create([
            'name' => 'User One',
            'email' => 'one@sasthika.test',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $user2 = User::query()->create([
            'name' => 'User Two',
            'email' => 'two@sasthika.test',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $order = Order::query()->create([
            'user_id' => $user1->id,
            'order_number' => 'SAS-12345678',
            'status' => 'pending',
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'subtotal_minor' => 10000,
            'shipping_amount_minor' => 5000,
            'total_amount_minor' => 15000,
            'shipping_address' => ['recipient_name' => 'User One', 'pin_code' => '638001', 'city' => 'Erode', 'state' => 'Tamil Nadu', 'address_line_1' => 'Main St', 'phone' => '9876543210'],
            'billing_address' => ['recipient_name' => 'User One', 'pin_code' => '638001', 'city' => 'Erode', 'state' => 'Tamil Nadu', 'address_line_1' => 'Main St', 'phone' => '9876543210'],
        ]);

        // User 2 tries to access User 1's order
        $this->actingAs($user2);
        $response = $this->get(route('account.orders.show', $order));
        $response->assertForbidden();

        // User 1 accesses their own order
        $this->actingAs($user1);
        $response = $this->get(route('account.orders.show', $order));
        $response->assertOk();
        $response->assertSee('SAS-12345678');
    }

    public function test_pin_code_validation_and_shipping_calculation(): void
    {
        ShippingZone::query()->create([
            'name' => 'Pan India',
            'states' => ['*'],
            'base_rate_minor' => 6000, // ₹60
            'free_shipping_threshold_minor' => 100000,
            'is_active' => true,
        ]);

        $user = User::query()->create([
            'name' => 'Shopper',
            'email' => 'shopper@sasthika.test',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $category = Category::query()->create(['name' => 'Seeds', 'slug' => 'seeds', 'is_published' => true]);
        $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Seed', 'slug' => 'seed', 'image' => 'media/canary-seed.webp', 'is_published' => true]);
        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'name' => '250g',
            'sku' => 'SED-250',
            'price_minor' => 20000,
            'is_active' => true,
        ]);
        Inventory::query()->create(['product_variant_id' => $variant->id, 'quantity' => 10]);

        $this->actingAs($user);
        $this->post(route('cart.add'), ['product_variant_id' => $variant->id, 'quantity' => 1]);

        // Invalid PIN code (not 6 digits)
        $response = $this->post(route('checkout.order.place'), [
            'recipient_name' => 'Shopper',
            'phone' => '9876543210',
            'address_line_1' => 'Street',
            'city' => 'City',
            'state' => 'Tamil Nadu',
            'pin_code' => '12345', // 5 digits
            'payment_method' => 'cod',
            'accepted_terms' => '1',
        ]);

        $response->assertSessionHasErrors(['pin_code']);

        // Valid 6-digit PIN code and complete checkout
        $response2 = $this->post(route('checkout.order.place'), [
            'recipient_name' => 'Shopper',
            'phone' => '9876543210',
            'address_line_1' => 'Street',
            'city' => 'City',
            'state' => 'Tamil Nadu',
            'pin_code' => '638001',
            'payment_method' => 'cod',
            'accepted_terms' => '1',
        ]);

        $response2->assertRedirect();
        $this->assertDatabaseHas('orders', ['user_id' => $user->id, 'shipping_amount_minor' => 6000]);
    }

    public function test_coupon_application_and_order_discount(): void
    {
        Coupon::query()->create([
            'code' => 'SASTHIKA10',
            'discount_type' => 'percentage',
            'discount_value' => 10, // 10%
            'min_order_amount_minor' => 1000,
            'is_active' => true,
        ]);

        $user = User::query()->create([
            'name' => 'Coupon Buyer',
            'email' => 'coupon@sasthika.test',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $category = Category::query()->create(['name' => 'Seeds', 'slug' => 'seeds', 'is_published' => true]);
        $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Seed', 'slug' => 'seed', 'image' => 'media/canary-seed.webp', 'is_published' => true]);
        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'name' => '500g',
            'sku' => 'SED-500',
            'price_minor' => 100000, // ₹1000
            'is_active' => true,
        ]);
        Inventory::query()->create(['product_variant_id' => $variant->id, 'quantity' => 10]);

        $this->actingAs($user);
        $this->post(route('cart.add'), ['product_variant_id' => $variant->id, 'quantity' => 1]);

        $response = $this->post(route('checkout.coupon.apply'), ['coupon_code' => 'SASTHIKA10']);
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $checkoutResponse = $this->get(route('checkout'));
        $checkoutResponse->assertOk();
        $checkoutResponse->assertSee('SASTHIKA10');
        $checkoutResponse->assertSee('-INR 100.00'); // 10% of 1000 = 100
    }
}
