<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\InventoryService;
use App\Services\PaymentService;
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

        $state = $defaultAddress?->state ?? 'Tamil Nadu';
        $shippingAmount = $checkoutService->calculateShipping($state, $subtotal);

        $appliedCouponCode = session('applied_coupon_code');
        $coupon = $appliedCouponCode ? \App\Models\Coupon::query()->where('code', $appliedCouponCode)->first() : null;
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

    public function placeOrder(
        Request $request,
        CartService $cartService,
        CheckoutService $checkoutService,
        PaymentService $paymentService,
        InventoryService $inventoryService
    ): RedirectResponse|View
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

        // Stock check before placing order
        foreach ($cart->items as $item) {
            $variant = $item->variant;
            $stock = $variant?->inventory?->quantity ?? 0;
            if ($stock < $item->quantity) {
                return back()->withErrors(['checkout' => "Insufficient stock for {$variant?->product?->name} ({$variant?->name}). Available: {$stock}, Requested: {$item->quantity}"]);
            }
        }

        $appliedCouponCode = session('applied_coupon_code');
        $coupon = $appliedCouponCode ? \App\Models\Coupon::query()->where('code', $appliedCouponCode)->first() : null;

        try {
            $order = $checkoutService->placeOrder([
                'shipping_address' => $shippingAddress,
                'payment_method' => $validated['payment_method'],
                'notes' => $request->input('notes'),
            ], $cart, $coupon);

            session()->forget('applied_coupon_code');

            if ($validated['payment_method'] === 'cod') {
                $paymentService->handleCodOrder($order, $inventoryService);
                return redirect()->route('account.orders.show', $order)->with('success', 'Order placed successfully with Cash on Delivery!');
            } else {
                // Online payment (Razorpay)
                $razorpayData = $paymentService->createRazorpayOrder($order);
                return view('pages.payment', [
                    'order' => $order,
                    'razorpayData' => $razorpayData,
                ]);
            }
        } catch (\Exception $e) {
            return back()->withErrors(['checkout' => $e->getMessage()]);
        }
    }

    public function verifyPayment(Request $request, PaymentService $paymentService, InventoryService $inventoryService): RedirectResponse
    {
        $validated = $request->validate([
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
        ]);

        try {
            $order = $paymentService->verifyAndCapturePayment($validated, $inventoryService);
            return redirect()->route('account.orders.show', $order)->with('success', 'Payment verified successfully and order is confirmed!');
        } catch (\Exception $e) {
            return redirect()->route('account')->with('error', 'Payment verification failed: ' . $e->getMessage());
        }
    }

    public function webhook(Request $request, PaymentService $paymentService)
    {
        $signature = $request->header('X-Razorpay-Signature', '');
        $payload = $request->all();

        $success = $paymentService->handleWebhook($payload, $signature);
        return response()->json(['status' => $success ? 'success' : 'ignored']);
    }
}
