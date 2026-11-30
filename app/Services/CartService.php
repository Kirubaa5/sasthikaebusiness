<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\ShoppingCart;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;

class CartService
{
    public function getCart(): ShoppingCart
    {
        if (!Schema::hasTable('shopping_carts')) {
            return new ShoppingCart();
        }

        if (!Session::isStarted()) {
            Session::start();
        }

        $user = auth()->user();
        $sessionId = Session::getId();

        if ($user) {
            $cart = ShoppingCart::query()->where('user_id', $user->id)->first();
            if (!$cart) {
                $guestCart = ShoppingCart::query()->where('session_id', $sessionId)->whereNull('user_id')->first()
                    ?? ShoppingCart::query()->whereNull('user_id')->latest()->first();

                if ($guestCart) {
                    $guestCart->update(['user_id' => $user->id, 'session_id' => null]);
                    $cart = $guestCart;
                } else {
                    $cart = ShoppingCart::query()->create(['user_id' => $user->id]);
                }
            } else {
                $guestCart = ShoppingCart::query()->where('session_id', $sessionId)->whereNull('user_id')->first()
                    ?? ShoppingCart::query()->whereNull('user_id')->latest()->first();

                if ($guestCart && $guestCart->id !== $cart->id) {
                    foreach ($guestCart->items as $gItem) {
                        $existing = $cart->items()->where('product_variant_id', $gItem->product_variant_id)->first();
                        if ($existing) {
                            $existing->update(['quantity' => $existing->quantity + $gItem->quantity]);
                        } else {
                            $gItem->update(['shopping_cart_id' => $cart->id]);
                        }
                    }
                    $guestCart->delete();
                }
            }
            return $cart->load('items.variant.product.images', 'items.variant.inventory');
        }

        $cart = ShoppingCart::query()->where('session_id', $sessionId)->whereNull('user_id')->first()
            ?? ShoppingCart::query()->whereNull('user_id')->latest()->first();

        if (!$cart) {
            $cart = ShoppingCart::query()->create(['session_id' => $sessionId, 'user_id' => null]);
        }

        return $cart->load('items.variant.product.images', 'items.variant.inventory');
    }

    public function mergeGuestCart(string $sessionId, User $user): void
    {
        if (!Schema::hasTable('shopping_carts')) {
            return;
        }

        $guestCart = ShoppingCart::query()->where('session_id', $sessionId)->whereNull('user_id')->first()
            ?? ShoppingCart::query()->whereNull('user_id')->latest()->first();

        if (!$guestCart) {
            return;
        }

        $userCart = ShoppingCart::query()->firstOrCreate(['user_id' => $user->id]);

        foreach ($guestCart->items as $gItem) {
            $existing = $userCart->items()->where('product_variant_id', $gItem->product_variant_id)->first();
            if ($existing) {
                $existing->update(['quantity' => $existing->quantity + $gItem->quantity]);
            } else {
                $gItem->update(['shopping_cart_id' => $userCart->id]);
            }
        }
        $guestCart->delete();
    }

    public function addItem(int $variantId, int $quantity = 1): CartItem
    {
        $variant = ProductVariant::query()->with('inventory')->findOrFail($variantId);
        if (!$variant->is_active) {
            abort(422, 'Selected variant is not available.');
        }

        $inventory = $variant->inventory?->quantity ?? 0;
        $cart = $this->getCart();

        $item = $cart->items()->where('product_variant_id', $variantId)->first();
        $currentQtyInCart = $item ? $item->quantity : 0;
        $newQty = $currentQtyInCart + $quantity;

        if ($inventory > 0 && $newQty > $inventory) {
            throw new \InvalidArgumentException('Requested quantity exceeds available stock (' . $inventory . ').');
        }

        if ($item) {
            $item->update(['quantity' => $newQty]);
        } else {
            $item = $cart->items()->create([
                'shopping_cart_id' => $cart->id,
                'product_variant_id' => $variantId,
                'quantity' => max(1, $quantity),
            ]);
        }

        return $item->load('variant.product');
    }

    public function updateItem(int $itemId, int $quantity): ?CartItem
    {
        $cart = $this->getCart();
        $item = $cart->items()->with('variant.inventory')->findOrFail($itemId);

        if ($quantity <= 0) {
            $item->delete();
            return null;
        }

        $inventory = $item->variant->inventory?->quantity ?? 0;
        if ($inventory > 0 && $quantity > $inventory) {
            throw new \InvalidArgumentException('Requested quantity exceeds available stock (' . $inventory . ').');
        }

        $item->update(['quantity' => $quantity]);
        return $item;
    }

    public function removeItem(int $itemId): void
    {
        $cart = $this->getCart();
        $cart->items()->where('id', $itemId)->delete();
    }

    public function calculateSubtotal(ShoppingCart $cart): int
    {
        if (!$cart->relationLoaded('items')) {
            return 0;
        }
        $subtotal = 0;
        foreach ($cart->items as $item) {
            $priceMinor = $item->variant?->price_minor ?? 0;
            $subtotal += $priceMinor * $item->quantity;
        }
        return $subtotal;
    }
}
