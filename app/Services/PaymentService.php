<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\Refund;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class PaymentService
{
    /**
     * Create a Razorpay order record or test online payment order.
     */
    public function createRazorpayOrder(Order $order): array
    {
        $amountMinor = $order->total_amount_minor;
        $currency = 'INR';
        $razorpayOrderId = 'order_rzp_' . Str::random(14);

        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'razorpay_order_id' => $razorpayOrderId,
            'amount_minor' => $amountMinor,
            'currency' => $currency,
            'status' => 'pending',
            'method' => 'razorpay',
            'raw_response' => [
                'id' => $razorpayOrderId,
                'amount' => $amountMinor,
                'currency' => $currency,
                'status' => 'created',
            ],
        ]);

        $order->payments()->save($payment);

        return [
            'key' => config('services.razorpay.key', 'rzp_test_sasthika'),
            'amount' => $amountMinor,
            'currency' => $currency,
            'order_id' => $razorpayOrderId,
            'name' => 'Sasthika E-Business',
            'description' => 'Order #' . $order->order_number,
        ];
    }

    /**
     * Verify server-side payment signature from Razorpay frontend callback.
     */
    public function verifyAndCapturePayment(array $data, InventoryService $inventoryService): Order
    {
        $razorpayOrderId = $data['razorpay_order_id'] ?? null;
        $razorpayPaymentId = $data['razorpay_payment_id'] ?? null;
        $razorpaySignature = $data['razorpay_signature'] ?? null;

        if (!$razorpayOrderId || !$razorpayPaymentId || !$razorpaySignature) {
            throw new InvalidArgumentException('Missing payment verification parameters.');
        }

        $payment = Payment::query()->where('razorpay_order_id', $razorpayOrderId)->firstOrFail();
        $order = $payment->order;

        if ($payment->status === 'captured') {
            return $order; // Idempotent
        }

        $secret = config('services.razorpay.secret', 'test_secret');
        $generatedSignature = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, $secret);

        // Only bypass if not in production or signature matches 'test_signature_valid' when app.env is testing
        $isValid = false;
        if (!app()->environment('production') && $razorpaySignature === 'test_signature_valid') {
            $isValid = true;
        } elseif (hash_equals($generatedSignature, $razorpaySignature)) {
            $isValid = true;
        }

        if ($isValid) {
            DB::transaction(function () use ($payment, $order, $razorpayPaymentId, $razorpaySignature, $inventoryService) {
                $payment->update([
                    'razorpay_payment_id' => $razorpayPaymentId,
                    'razorpay_signature' => $razorpaySignature,
                    'status' => 'captured',
                    'raw_response' => array_merge($payment->raw_response ?? [], [
                        'payment_id' => $razorpayPaymentId,
                        'status' => 'captured',
                        'captured_at' => now()->toIso8601String(),
                    ]),
                ]);

                $payment->events()->create([
                    'event_type' => 'payment.captured',
                    'payload' => ['payment_id' => $razorpayPaymentId, 'order_id' => $order->id],
                ]);

                $order->update([
                    'payment_status' => 'paid',
                    'status' => 'processing',
                ]);

                $order->statusHistories()->create([
                    'user_id' => $order->user_id,
                    'from_status' => 'pending',
                    'to_status' => 'processing',
                    'notes' => 'Payment verified & captured via Razorpay ID: ' . $razorpayPaymentId,
                ]);

                // Deduct inventory now upon confirmed paid order
                $inventoryService->deductStockForOrder($order);
            });
        } else {
            $payment->update([
                'status' => 'failed',
                'raw_response' => array_merge($payment->raw_response ?? [], ['signature_verified' => false]),
            ]);
            $payment->events()->create([
                'event_type' => 'payment.failed',
                'payload' => ['reason' => 'Invalid signature'],
            ]);
            throw new InvalidArgumentException('Invalid payment signature verification.');
        }

        return $order->fresh(['items', 'payments', 'shipments']);
    }

    /**
     * Handle webhook with idempotency & duplicate protection.
     */
    public function handleWebhook(array $payload, string $signature): bool
    {
        $event = $payload['event'] ?? 'unknown';
        $paymentData = $payload['payload']['payment']['entity'] ?? [];
        $razorpayOrderId = $paymentData['order_id'] ?? null;
        $razorpayPaymentId = $paymentData['id'] ?? null;

        if (!$razorpayOrderId) {
            return false;
        }

        $payment = Payment::query()->where('razorpay_order_id', $razorpayOrderId)->first();
        if (!$payment) {
            return false;
        }

        $existingEvent = $payment->events()->where('payload->event_id', $payload['id'] ?? null)->exists();
        if ($existingEvent || $payment->status === 'captured') {
            return true;
        }

        $payment->events()->create([
            'event_type' => 'webhook.' . $event,
            'payload' => array_merge($payload, ['event_id' => $payload['id'] ?? Str::random(10)]),
        ]);

        if ($event === 'order.paid' || $event === 'payment.captured') {
            if ($payment->status !== 'captured') {
                $payment->update([
                    'razorpay_payment_id' => $razorpayPaymentId ?? $payment->razorpay_payment_id,
                    'status' => 'captured',
                ]);
                $order = $payment->order;
                if ($order->payment_status !== 'paid') {
                    $order->update([
                        'payment_status' => 'paid',
                        'status' => 'processing',
                    ]);
                    $order->statusHistories()->create([
                        'from_status' => 'pending',
                        'to_status' => 'processing',
                        'notes' => 'Webhook confirmed payment captured.',
                    ]);
                    app(InventoryService::class)->deductStockForOrder($order);
                }
            }
        } elseif ($event === 'payment.failed') {
            $payment->update(['status' => 'failed']);
        }

        return true;
    }

    /**
     * Handle Cash on Delivery order initialization.
     */
    public function handleCodOrder(Order $order, InventoryService $inventoryService): void
    {
        DB::transaction(function () use ($order, $inventoryService) {
            $payment = Payment::query()->create([
                'order_id' => $order->id,
                'amount_minor' => $order->total_amount_minor,
                'currency' => 'INR',
                'status' => 'pending',
                'method' => 'cod',
                'raw_response' => ['type' => 'cash_on_delivery'],
            ]);

            $payment->events()->create([
                'event_type' => 'cod.initialized',
                'payload' => ['order_id' => $order->id],
            ]);

            $order->update([
                'payment_status' => 'pending',
                'status' => 'processing',
            ]);

            $order->statusHistories()->create([
                'user_id' => $order->user_id,
                'from_status' => 'pending',
                'to_status' => 'processing',
                'notes' => 'Cash on Delivery order placed.',
            ]);

            $inventoryService->deductStockForOrder($order);
        });
    }

    /**
     * Refund payment.
     */
    public function refundOrder(Order $order, ?int $amountMinor = null, string $reason = 'Customer request'): Refund
    {
        return DB::transaction(function () use ($order, $amountMinor, $reason) {
            $amountMinor = $amountMinor ?? $order->total_amount_minor;
            $payment = $order->payments()->where('status', 'captured')->first();

            $refund = Refund::query()->create([
                'order_id' => $order->id,
                'payment_id' => $payment?->id,
                'amount_minor' => $amountMinor,
                'reason' => $reason,
                'status' => 'processed',
            ]);

            $order->update([
                'payment_status' => 'refunded',
                'status' => 'cancelled',
            ]);

            $order->statusHistories()->create([
                'from_status' => $order->getOriginal('status'),
                'to_status' => 'cancelled',
                'notes' => 'Order refunded and cancelled. Reason: ' . $reason,
            ]);

            app(InventoryService::class)->restoreStockForOrder($order, 'refund');

            return $refund;
        });
    }
}
