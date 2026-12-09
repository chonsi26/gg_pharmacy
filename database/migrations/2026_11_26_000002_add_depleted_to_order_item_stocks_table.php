<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('order_item_stocks', 'depleted')) {
            Schema::table('order_item_stocks', function (Blueprint $table) {
                // True when this order emptied the batch, which made the next
                // batch take over as active. Cancelling the order uses it to
                // hand the active role back to the original batch.
                $table->boolean('depleted')->default(false)->after('quantity');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('order_item_stocks', 'depleted')) {
            Schema::table('order_item_stocks', function (Blueprint $table) {
                $table->dropColumn('depleted');
            });
        }
    }
};
