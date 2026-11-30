<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\ShoppingCart;
use App\Models\ShippingZone;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CheckoutService
{
    public function validatePinCode(string $pinCode): void
    {
        if (!preg_match('/^\d{6}$/', trim($pinCode))) {
            throw new InvalidArgumentException('Invalid Indian PIN code. Must be exactly 6 digits.');
        }
    }

    public function calculateShipping(string $state, int $subtotalMinor): int
    {
        return ShippingZone::calculateRateFor($state, $subtotalMinor);
    }

    public function applyCoupon(string $code, int $subtotalMinor): ?Coupon
    {
        $coupon = Coupon::query()->where('code', trim($code))->first();
        if (!$coupon || !$coupon->isValidForAmount($subtotalMinor)) {
            return null;
        }
        return $coupon;
    }

    public function placeOrder(array $data, ShoppingCart $cart, ?Coupon $coupon = null): Order
    {
        if ($cart->items->isEmpty()) {
            throw new InvalidArgumentException('Cannot place an order with an empty shopping bag.');
        }

        $this->validatePinCode($data['shipping_address']['pin_code']);

        $subtotalMinor = app(CartService::class)->calculateSubtotal($cart);
        $shippingAmountMinor = $this->calculateShipping($data['shipping_address']['state'], $subtotalMinor);

        $discountAmountMinor = 0;
        if ($coupon && $coupon->isValidForAmount($subtotalMinor)) {
            $discountAmountMinor = $coupon->calculateDiscount($subtotalMinor);
            $coupon->increment('used_count');
        }

        $totalAmountMinor = max(0, $subtotalMinor + $shippingAmountMinor - $discountAmountMinor);

        $order = Order::query()->create([
            'user_id' => auth()->id(),
            'order_number' => 'SAS-' . strtoupper(Str::random(8)),
            'status' => 'pending',
            'payment_method' => $data['payment_method'] ?? 'online',
            'payment_status' => ($data['payment_method'] ?? 'online') === 'cod' ? 'pending' : 'paid', // test payment success or cod pending
            'subtotal_minor' => $subtotalMinor,
            'shipping_amount_minor' => $shippingAmountMinor,
            'discount_amount_minor' => $discountAmountMinor,
            'total_amount_minor' => $totalAmountMinor,
            'shipping_address' => $data['shipping_address'],
            'billing_address' => $data['billing_address'] ?? $data['shipping_address'],
            'notes' => $data['notes'] ?? null,
        ]);

        foreach ($cart->items as $item) {
            $variant = $item->variant;
            $unitPrice = $variant?->price_minor ?? 0;
            $itemSubtotal = $unitPrice * $item->quantity;

            $order->items()->create([
                'product_variant_id' => $variant?->id,
                'product_name' => $variant?->product?->name ?? 'Seed Product',
                'variant_name' => $variant?->name ?? 'Standard',
                'sku' => $variant?->sku ?? 'SKU-' . $item->id,
                'unit_price_minor' => $unitPrice,
                'quantity' => $item->quantity,
                'subtotal_minor' => $itemSubtotal,
            ]);

            // Decrement inventory
            if ($variant && $variant->inventory) {
                $variant->inventory->decrement('quantity', $item->quantity);
            }
        }

        // Clear cart
        $cart->items()->delete();

        return $order->load('items');
    }
}
