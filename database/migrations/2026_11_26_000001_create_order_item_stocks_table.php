<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Ledger of which stock batch(es) each order item was deducted from.
        // order_items.stock_id can only name one batch, but a large order can
        // spill from the active batch into the next one, so cancelling needs
        // to know every batch to give quantity back to. Older orders have no
        // rows here and fall back to order_items.stock_id when released.
        Schema::create('order_item_stocks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_item_id')
                  ->constrained('order_items')
                  ->cascadeOnDelete();

            $table->foreignId('stock_id')
                  ->nullable()
                  ->constrained('stocks')
                  ->nullOnDelete();

            $table->unsignedInteger('quantity');

            $table->timestamps();

            $table->index('order_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_stocks');
    }
};
