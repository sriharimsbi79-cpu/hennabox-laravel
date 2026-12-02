<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who is an admin, and customer profiles.
 *
 * An admin with no store is the owner and sees every store. An admin with a
 * store sees only that store's orders and stock.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('store_id', 60)->nullable(); // null = owner
            $table->timestamps();

            // Deleting a store removes its staff's admin access. (Never set null:
            // an admin with no store is the owner.)
            $table->foreign('store_id')->references('id')->on('stores')
                ->cascadeOnUpdate()->cascadeOnDelete();
        });

        Schema::create('customer_profiles', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('full_name', 120)->nullable();
            $table->string('phone', 15)->nullable();   // 10-digit Indian mobile
            $table->string('gender', 10)->nullable();  // Ladies | Gents
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_profiles');
        Schema::dropIfExists('admins');
    }
};
