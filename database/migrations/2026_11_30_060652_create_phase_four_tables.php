<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. payments
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('razorpay_order_id')->nullable()->index();
            $table->string('razorpay_payment_id')->nullable()->index();
            $table->string('razorpay_signature')->nullable();
            $table->unsignedBigInteger('amount_minor');
            $table->string('currency')->default('INR');
            $table->string('status')->default('pending')->index(); // pending, authorized, captured, failed, refunded
            $table->string('method')->default('online'); // razorpay, cod, test
            $table->json('raw_response')->nullable();
            $table->timestamps();
        });

        // 2. payment_events
        Schema::create('payment_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->string('event_type')->index(); // order.paid, payment.failed, webhook.received, etc.
            $table->json('payload');
            $table->timestamps();
        });

        // 3. shipments
        Schema::create('shipments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('courier_name'); // e.g. Blue Dart, Delhivery, DTDC, India Post
            $table->string('tracking_number')->index();
            $table->string('tracking_url')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });

        // 4. order_status_histories
        Schema::create('order_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 5. inventory_transactions
        Schema::create('inventory_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type')->index(); // sale, restock, adjustment, reservation
            $table->integer('quantity_delta'); // e.g. -2 for sale, +10 for restock
            $table->unsignedInteger('previous_quantity');
            $table->unsignedInteger('new_quantity');
            $table->timestamps();
        });

        // 6. refunds
        Schema::create('refunds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->text('reason')->nullable();
            $table->string('status')->default('pending')->index(); // pending, processed, failed
            $table->timestamps();
        });

        // 7. admin_activity_logs
        Schema::create('admin_activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action')->index(); // order_status_updated, inventory_adjusted, payment_refunded, etc.
            $table->text('description');
            $table->string('ip_address')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_activity_logs');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('inventory_transactions');
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('payments');
    }
};
