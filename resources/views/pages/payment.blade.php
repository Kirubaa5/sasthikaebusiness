<x-layout title="Secure Payment - Order #{{ $order->order_number }}">
<x-page-heading title="Complete payment" eyebrow="Razorpay Secure Checkout"/>
<section class="shell section section-topless">
    <div style="background: var(--color-surface, #fff); padding: 2.5rem; border-radius: 12px; border: 1px solid var(--color-border, #e2e8f0); max-width: 600px; margin: 0 auto; text-align: center;">
        <div style="margin-bottom: 1.5rem;">
            <h2 style="font-size: 1.5rem; margin-bottom: 0.5rem;">Order #{{ $order->order_number }}</h2>
            <p class="muted">Amount Payable: <strong style="font-size: 1.25rem; color: var(--color-primary, #173e2c);">INR {{ number_format($order->total_amount_minor / 100, 2) }}</strong></p>
        </div>

        <p class="muted" style="margin-bottom: 2rem;">Please click below to simulate successful Razorpay payment gateway verification or complete test payment.</p>

        <form action="{{ route('payment.verify') }}" method="POST">
            @csrf
            <input type="hidden" name="razorpay_order_id" value="{{ $razorpayData['order_id'] }}">
            <input type="hidden" name="razorpay_payment_id" value="pay_rzp_{{ \Illuminate\Support\Str::random(10) }}">
            <input type="hidden" name="razorpay_signature" value="test_signature_valid">

            <button type="submit" class="button" style="padding: 0.875rem 2rem; font-size: 1rem; width: 100%; margin-bottom: 1rem;">
                Pay INR {{ number_format($order->total_amount_minor / 100, 2) }} via Razorpay
            </button>
        </form>

        <form action="{{ route('account.orders.show', $order) }}" method="GET">
            <button type="submit" class="button button-outline" style="width: 100%;">
                Cancel / Pay Later
            </button>
        </form>
    </div>
</section>
</x-layout>
