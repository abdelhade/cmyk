<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->decimal('stock_qty', 14, 3)->default(0)->after('is_active');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->decimal('paid_amount', 12, 2)->default(0)->after('total_amount');
        });

        Schema::table('purchase_order_lines', function (Blueprint $table) {
            $table->foreignId('item_id')->nullable()->after('purchase_order_id')->constrained('items')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('purchase_order_lines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('item_id');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn('paid_amount');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('stock_qty');
        });
    }
};
