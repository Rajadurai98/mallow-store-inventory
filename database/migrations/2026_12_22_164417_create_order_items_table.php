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
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();
            
            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->integer('quantity');

            // Snapshot of product pricing at purchase time
            $table->decimal('unit_price', 12, 2);
            $table->decimal('tax_percentage', 5, 2);
            
            $table->decimal('line_subtotal', 12, 2);
            $table->decimal('tax_amount', 12, 2);
            $table->decimal('line_total', 12, 2);

            $table->timestamps();

            // Indexes for foreign key lookups
            $table->index('order_id', 'idx_order_items_order_id');

            $table->index('product_id', 'idx_order_items_product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
