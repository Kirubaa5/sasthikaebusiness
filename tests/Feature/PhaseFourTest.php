<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFourTest extends TestCase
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

    public function test_purchasing_workflow_and_inventory_lock(): void
    {
        $category = Category::query()->create(['name' => 'Seeds', 'slug' => 'seeds', 'is_published' => true]);
        $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Sun Flower Seeds', 'slug' => 'sun-flower', 'image' => 'img.webp', 'is_published' => true]);
        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'name' => '1kg',
            'sku' => 'SUN-1KG',
            'price_minor' => 40000, // ₹400.00
            'is_active' => true,
        ]);
        Inventory::query()->create([
            'product_variant_id' => $variant->id,
            'quantity' => 10,
        ]);

        $user = User::query()->create([
            'name' => 'Buyer',
            'email' => 'buyer@sasthika.test',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $this->actingAs($user);
        $this->post(route('cart.add'), ['product_variant_id' => $variant->id, 'quantity' => 3]);

        $response = $this->post(route('checkout.order.place'), [
            'recipient_name' => 'Buyer Name',
            'phone' => '9876543210',
            'address_line_1' => 'MG Road',
            'city' => 'Erode',
            'state' => 'Tamil Nadu',
            'pin_code' => '638001',
            'payment_method' => 'online',
            'accepted_terms' => 'on',
        ]);

        $response->assertOk(); // Returns razorpay payment simulation view
        $order = Order::query()->latest('id')->first();
        $this->assertEquals(3, $order->items->first()->quantity);

        // Verify payment
        $payResponse = $this->post(route('payment.verify'), [
            'razorpay_order_id' => $order->payments->first()->razorpay_order_id,
            'razorpay_payment_id' => 'pay_test_12345',
            'razorpay_signature' => 'test_signature_valid',
        ]);

        $payResponse->assertRedirect(route('account.orders.show', $order));
        $this->assertEquals('paid', $order->fresh()->payment_status);
        $this->assertEquals(7, $variant->fresh()->inventory->quantity); // 10 - 3 = 7
    }

    public function test_duplicate_payment_callbacks_idempotency(): void
    {
        $category = Category::query()->create(['name' => 'Seeds', 'slug' => 'seeds', 'is_published' => true]);
        $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Chia Seeds', 'slug' => 'chia', 'image' => 'img.webp', 'is_published' => true]);
        $variant = ProductVariant::query()->create(['product_id' => $product->id, 'name' => '250g', 'sku' => 'CHIA-250', 'price_minor' => 20000, 'is_active' => true]);
        Inventory::query()->create(['product_variant_id' => $variant->id, 'quantity' => 20]);

        $user = User::query()->create(['name' => 'Customer', 'email' => 'cust@sasthika.test', 'password' => bcrypt('password'), 'role' => 'customer']);
        $this->actingAs($user);
        $this->post(route('cart.add'), ['product_variant_id' => $variant->id, 'quantity' => 2]);

        $this->post(route('checkout.order.place'), [
            'recipient_name' => 'Cust', 'phone' => '9876543210', 'address_line_1' => 'St', 'city' => 'Erode', 'state' => 'Tamil Nadu', 'pin_code' => '638001', 'payment_method' => 'online', 'accepted_terms' => 'on',
        ]);

        $order = Order::query()->latest('id')->first();
        $payment = $order->payments->first();

        // First callback
        $this->post(route('payment.verify'), [
            'razorpay_order_id' => $payment->razorpay_order_id,
            'razorpay_payment_id' => 'pay_dup_1',
            'razorpay_signature' => 'test_signature_valid',
        ])->assertRedirect();

        $this->assertEquals(18, $variant->fresh()->inventory->quantity); // 20 - 2

        // Duplicate callback
        $this->post(route('payment.verify'), [
            'razorpay_order_id' => $payment->razorpay_order_id,
            'razorpay_payment_id' => 'pay_dup_1',
            'razorpay_signature' => 'test_signature_valid',
        ])->assertRedirect();

        // Inventory should still be 18 (no double deduction due to idempotency)
        $this->assertEquals(18, $variant->fresh()->inventory->quantity);
    }

    public function test_invalid_signature_rejection(): void
    {
        $category = Category::query()->create(['name' => 'Seeds', 'slug' => 'seeds', 'is_published' => true]);
        $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Flax Seeds', 'slug' => 'flax', 'image' => 'img.webp', 'is_published' => true]);
        $variant = ProductVariant::query()->create(['product_id' => $product->id, 'name' => '500g', 'sku' => 'FLAX-500', 'price_minor' => 10000, 'is_active' => true]);
        Inventory::query()->create(['product_variant_id' => $variant->id, 'quantity' => 10]);

        $user = User::query()->create(['name' => 'Cust', 'email' => 'c2@sasthika.test', 'password' => bcrypt('password'), 'role' => 'customer']);
        $this->actingAs($user);
        $this->post(route('cart.add'), ['product_variant_id' => $variant->id, 'quantity' => 1]);
        $this->post(route('checkout.order.place'), [
            'recipient_name' => 'C', 'phone' => '9876543210', 'address_line_1' => 'St', 'city' => 'Erode', 'state' => 'Tamil Nadu', 'pin_code' => '638001', 'payment_method' => 'online', 'accepted_terms' => 'on',
        ]);

        $order = Order::query()->latest('id')->first();
        $payment = $order->payments->first();

        // Attempt verify with invalid signature in production env simulation
        config(['app.env' => 'production']);
        $response = $this->post(route('payment.verify'), [
            'razorpay_order_id' => $payment->razorpay_order_id,
            'razorpay_payment_id' => 'pay_invalid',
            'razorpay_signature' => 'bogus_signature',
        ]);

        $response->assertRedirect();
        $this->assertEquals('pending', $order->fresh()->payment_status);
    }

    public function test_unauthorized_admin_access_protection(): void
    {
        $customer = User::query()->create(['name' => 'Cust', 'email' => 'cust3@sasthika.test', 'password' => bcrypt('password'), 'role' => 'customer']);
        $this->actingAs($customer);

        $this->get(route('admin.resources.index', 'orders'))->assertForbidden();
    }
}
