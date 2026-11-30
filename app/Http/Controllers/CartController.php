<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(CartService $cartService): View
    {
        $cart = $cartService->getCart();
        $subtotal = $cartService->calculateSubtotal($cart);

        return view('pages.cart', [
            'cart' => $cart,
            'subtotal' => $subtotal,
        ]);
    }

    public function add(Request $request, CartService $cartService): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'product_variant_id' => ['required', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $cartService->addItem($validated['product_variant_id'], $validated['quantity']);
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
            return back()->withErrors(['cart' => $e->getMessage()]);
        }

        if ($request->expectsJson()) {
            $cart = $cartService->getCart();
            return response()->json([
                'success' => true,
                'message' => 'Item added to bag.',
                'count' => $cart->items->sum('quantity'),
                'subtotal' => $cartService->calculateSubtotal($cart),
            ]);
        }

        return redirect()->route('cart')->with('success', 'Item added to bag.');
    }

    public function update(Request $request, CartService $cartService): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'cart_item_id' => ['required', 'exists:cart_items,id'],
            'quantity' => ['required', 'integer', 'min:0'],
        ]);

        try {
            $cartService->updateItem($validated['cart_item_id'], $validated['quantity']);
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
            return back()->withErrors(['cart' => $e->getMessage()]);
        }

        if ($request->expectsJson()) {
            $cart = $cartService->getCart();
            return response()->json([
                'success' => true,
                'count' => $cart->items->sum('quantity'),
                'subtotal' => $cartService->calculateSubtotal($cart),
            ]);
        }

        return redirect()->route('cart');
    }

    public function remove(Request $request, CartService $cartService): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'cart_item_id' => ['required', 'exists:cart_items,id'],
        ]);

        $cartService->removeItem($validated['cart_item_id']);

        if ($request->expectsJson()) {
            $cart = $cartService->getCart();
            return response()->json([
                'success' => true,
                'count' => $cart->items->sum('quantity'),
                'subtotal' => $cartService->calculateSubtotal($cart),
            ]);
        }

        return redirect()->route('cart');
    }

    public function drawer(CartService $cartService): JsonResponse
    {
        $cart = $cartService->getCart();
        $subtotal = $cartService->calculateSubtotal($cart);

        return response()->json([
            'count' => $cart->items->sum('quantity'),
            'subtotal' => $subtotal,
            'subtotal_formatted' => '₹' . number_format($subtotal / 100, 2),
            'items' => $cart->items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->variant?->product?->name . ' (' . $item->variant?->name . ')',
                    'quantity' => $item->quantity,
                    'price' => '₹' . number_format(($item->variant?->price_minor ?? 0) / 100, 2),
                    'image' => $item->variant?->product?->image,
                ];
            }),
        ]);
    }
}
