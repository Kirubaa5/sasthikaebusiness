<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(CartService $cartService, CheckoutService $checkoutService): View|RedirectResponse
    {
        $user = auth()->user();
        if (!$user) {
            return redirect()->route('login')->with('notice', 'Please sign in with Google to proceed with checkout.');
        }

        $cart = $cartService->getCart();
        if ($cart->items->isEmpty()) {
            return redirect()->route('cart')->with('notice', 'Your shopping bag is empty.');
        }

        $subtotal = $cartService->calculateSubtotal($cart);
        $user->load('addresses');
        $defaultAddress = $user->addresses->firstWhere('is_default', true) ?? $user->addresses->first();

        // Calculate default shipping for default address state or default state
        $state = $defaultAddress?->state ?? 'Tamil Nadu';
        $shippingAmount = $checkoutService->calculateShipping($state, $subtotal);

        $appliedCouponCode = session('applied_coupon_code');
        $coupon = $appliedCouponCode ? Coupon::query()->where('code', $appliedCouponCode)->first() : null;
        $discountAmount = $coupon ? $coupon->calculateDiscount($subtotal) : 0;

        $total = max(0, $subtotal + $shippingAmount - $discountAmount);

        return view('pages.checkout', [
            'cart' => $cart,
            'user' => $user,
            'addresses' => $user->addresses,
            'defaultAddress' => $defaultAddress,
            'subtotal' => $subtotal,
            'shippingAmount' => $shippingAmount,
            'coupon' => $coupon,
            'discountAmount' => $discountAmount,
            'total' => $total,
        ]);
    }

    public function applyCoupon(Request $request, CartService $cartService, CheckoutService $checkoutService): RedirectResponse
    {
        $validated = $request->validate([
            'coupon_code' => ['required', 'string', 'max:50'],
        ]);

        $cart = $cartService->getCart();
        $subtotal = $cartService->calculateSubtotal($cart);

        $coupon = $checkoutService->applyCoupon($validated['coupon_code'], $subtotal);

        if (!$coupon) {
            return back()->withErrors(['coupon' => 'Invalid or expired coupon code, or minimum order amount not met.']);
        }

        session(['applied_coupon_code' => $coupon->code]);

        return back()->with('success', 'Coupon applied successfully.');
    }

    public function removeCoupon(): RedirectResponse
    {
        session()->forget('applied_coupon_code');
        return back()->with('success', 'Coupon removed.');
    }

    public function placeOrder(Request $request, CartService $cartService, CheckoutService $checkoutService): RedirectResponse
    {
        $user = auth()->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $cart = $cartService->getCart();
        if ($cart->items->isEmpty()) {
            return redirect()->route('cart')->with('error', 'Your bag is empty.');
        }

        $validated = $request->validate([
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pin_code' => ['required', 'regex:/^\d{6}$/'],
            'payment_method' => ['required', 'in:online,cod'],
            'accepted_terms' => ['required', 'accepted'],
        ]);

        $shippingAddress = [
            'recipient_name' => $validated['recipient_name'],
            'phone' => $validated['phone'],
            'address_line_1' => $validated['address_line_1'],
            'address_line_2' => $validated['address_line_2'] ?? null,
            'city' => $validated['city'],
            'state' => $validated['state'],
            'pin_code' => $validated['pin_code'],
        ];

        $appliedCouponCode = session('applied_coupon_code');
        $coupon = $appliedCouponCode ? Coupon::query()->where('code', $appliedCouponCode)->first() : null;

        try {
            $order = $checkoutService->placeOrder([
                'shipping_address' => $shippingAddress,
                'payment_method' => $validated['payment_method'],
                'notes' => $request->input('notes'),
            ], $cart, $coupon);

            session()->forget('applied_coupon_code');
        } catch (\Exception $e) {
            return back()->withErrors(['checkout' => $e->getMessage()]);
        }

        return redirect()->route('account.orders.show', $order)->with('success', 'Order placed successfully!');
    }
}
