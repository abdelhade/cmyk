<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index('created_at', 'orders_created_at_idx');
            $table->index('invoiced_at', 'orders_invoiced_at_idx');
        });

        Schema::table('journal_entries', function (Blueprint $table) {
            $table->index('entry_date', 'journal_entries_entry_date_idx');
        });

        Schema::table('customer_ledger_entries', function (Blueprint $table) {
            $table->index(['entry_type', 'entry_date'], 'customer_ledger_type_date_idx');
        });

        Schema::table('supplier_ledger_entries', function (Blueprint $table) {
            $table->index(['entry_type', 'entry_date'], 'supplier_ledger_type_date_idx');
        });
    }

    public function down(): void
    {
        Schema::table('supplier_ledger_entries', function (Blueprint $table) {
            $table->dropIndex('supplier_ledger_type_date_idx');
        });

        Schema::table('customer_ledger_entries', function (Blueprint $table) {
            $table->dropIndex('customer_ledger_type_date_idx');
        });

        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropIndex('journal_entries_entry_date_idx');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_created_at_idx');
            $table->dropIndex('orders_invoiced_at_idx');
        });
    }
};
