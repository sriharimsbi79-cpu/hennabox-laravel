<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stores, shades, box sizes and coupons.
 *
 * Same columns and ids as the old Supabase tables, so data can be copied
 * across as it is: a shade's and a box size's id is its name ("Dark Brown",
 * "Medium"), a store's id is a short slug ("siva-saloon"), a coupon's id is
 * its code. Money is whole rupees.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->string('id', 60)->primary();          // slug, e.g. siva-saloon
            $table->string('name', 120);                  // shown on the website
            $table->string('address', 255);
            $table->string('town', 120);
            $table->string('pincode', 10);
            $table->string('maps_url', 500)->nullable();
            $table->boolean('active')->default(true);     // taking orders
            $table->boolean('archived')->default(false);  // closed for good, kept for old orders
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();

            $table->unique('name');
        });

        Schema::create('shades', function (Blueprint $table) {
            $table->string('id', 60)->primary();          // name, e.g. Dark Brown
            $table->string('note', 120);
            $table->string('hex', 7);                     // swatch colour, #rrggbb
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('box_sizes', function (Blueprint $table) {
            $table->string('id', 30)->primary();          // Small, Medium, Large
            $table->string('description', 160)->nullable(); // new: was hard-coded in the old app
            $table->unsignedSmallInteger('grams');
            $table->unsignedInteger('price');             // rupees
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->string('code', 40)->primary();        // stored in capitals
            $table->string('discount_type', 10);          // flat | percent
            $table->unsignedInteger('discount_value');    // rupees, or percent
            $table->unsignedInteger('min_order')->default(0); // rupees
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('box_sizes');
        Schema::dropIfExists('shades');
        Schema::dropIfExists('stores');
    }
};
