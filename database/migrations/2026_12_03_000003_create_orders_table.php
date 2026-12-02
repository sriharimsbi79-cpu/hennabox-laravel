<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Orders. Same columns as the old Supabase table.
 *
 * Shade, size and grams are copied onto the order so an old order still reads
 * right after the catalog changes. Times are Asia/Kolkata (the app timezone).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('ref', 12)->unique();             // HB-1A2B3C, what the customer sees
            $table->foreignId('customer_id')->nullable()      // null = guest order
                ->constrained('users')->nullOnDelete();
            $table->string('customer_name', 120);
            $table->string('phone', 15);
            $table->string('who', 10);                        // Ladies | Gents

            $table->string('shade_id', 60);
            $table->string('size_id', 30);
            $table->unsignedSmallInteger('grams');
            $table->string('store_id', 60);

            $table->unsignedTinyInteger('soak_hours');
            $table->dateTime('soak_start');
            $table->dateTime('pickup_at');                    // ready time
            $table->dateTime('use_by');                       // collect-by time

            $table->boolean('apply_service')->default(false); // in-store application
            $table->unsignedInteger('service_fee')->default(0);
            $table->string('coupon_code', 40)->nullable();
            $table->unsignedInteger('discount')->default(0);
            $table->unsignedInteger('total');                 // rupees

            $table->string('payment_method', 10);             // counter | online
            $table->string('payment_status', 12)->default('due'); // due | paid | refund_due | refunded | void
            $table->string('razorpay_order_id', 40)->nullable()->unique();
            $table->string('razorpay_payment_id', 40)->nullable();

            $table->string('status', 12)->default('new');     // new | soaking | ready | collected | cancelled
            $table->timestamps();

            $table->foreign('shade_id')->references('id')->on('shades')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('size_id')->references('id')->on('box_sizes')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('store_id')->references('id')->on('stores')->cascadeOnUpdate()->restrictOnDelete();

            $table->index(['status', 'soak_start']);   // soak plan, dashboard
            $table->index(['store_id', 'created_at']); // store admin lists
            $table->index('phone');                    // track by phone
            $table->index('created_at');               // date filters, CSV export
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
