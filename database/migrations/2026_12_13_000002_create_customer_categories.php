<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->foreignId('customer_category_id')
                ->nullable()
                ->after('classification')
                ->constrained('customer_categories')
                ->nullOnDelete();
        });

        $now = now();
        $names = DB::table('customers')
            ->whereNotNull('classification')
            ->where('classification', '!=', '')
            ->distinct()
            ->pluck('classification');

        foreach ($names as $name) {
            $id = DB::table('customer_categories')->insertGetId([
                'name' => $name,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('customers')
                ->where('classification', $name)
                ->update(['customer_category_id' => $id]);
        }

        foreach (['جملة', 'تجزئة', 'وكيل'] as $name) {
            if (! DB::table('customer_categories')->where('name', $name)->exists()) {
                DB::table('customer_categories')->insert([
                    'name' => $name,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_category_id');
        });

        Schema::dropIfExists('customer_categories');
    }
};
