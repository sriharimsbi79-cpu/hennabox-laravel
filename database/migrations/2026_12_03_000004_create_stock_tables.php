<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Box stock per place, and the history of every change.
 *
 * location is "main" (main stock, where new boxes arrive) or a store id.
 * New boxes are added to main, sent to stores, and one box is used at a store
 * when an order there starts soaking.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock', function (Blueprint $table) {
            $table->id();
            $table->string('location', 60);              // main | store id
            $table->string('size_id', 30);
            $table->integer('qty')->default(0);
            $table->unsignedInteger('low_at')->default(10); // warn when qty <= low_at (old app: 10)
            $table->timestamps();

            $table->unique(['location', 'size_id']);
            $table->foreign('size_id')->references('id')->on('box_sizes')->cascadeOnUpdate()->cascadeOnDelete();
        });

        Schema::create('stock_moves', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 10);                  // add | send | use | adjust
            $table->string('size_id', 30);
            $table->integer('qty');                      // adjust can be negative
            $table->string('from_location', 60)->nullable();
            $table->string('to_location', 60)->nullable();
            $table->uuid('order_id')->nullable();        // set for "use"
            $table->string('note', 255)->nullable();
            $table->foreignId('by_user')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('size_id')->references('id')->on('box_sizes')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('order_id')->references('id')->on('orders')->nullOnDelete();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_moves');
        Schema::dropIfExists('stock');
    }
};
