<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('shippings', function (Blueprint $table) {
            $table->id('shipping_id');
            $table->bigInteger('order_id'); // Changed to signed bigint to match orders.order_id
            $table->string('tracking_number')->unique();
            $table->string('status')->default('Pending'); // Pending, Shipped, Delivered
            $table->dateTime('shipped_at')->nullable();
            $table->dateTime('estimated_arrival')->nullable();
            $table->timestamps();

            // $table->foreign('order_id')->references('order_id')->on('orders')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shippings');
    }
};
