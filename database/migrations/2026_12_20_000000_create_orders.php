<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->boolean('is_demo')->default(false);
            $table->json('payer');
            $table->string('stage');
            $table->string('payment_status');
            $table->unsignedInteger('version')->default(1);
            $table->string('invoice_path')->nullable();
            $table->boolean('invoice_needs_update')->default(false);
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->unique(['order_id', 'position']);
            $table->string('client_name');
            $table->unsignedInteger('quantity');
            $table->string('unit');
            $table->string('status');
            $table->string('supplier_name')->nullable();
            $table->string('supplier_sku')->nullable();
            $table->unsignedBigInteger('unit_price_kopecks')->nullable();
            $table->string('shipping_eta')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
