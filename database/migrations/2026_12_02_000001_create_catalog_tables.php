<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('item_groups')->nullOnDelete();
            $table->string('name');
            $table->string('activity_type')->default('offset'); // offset, screen, signage, digital, raw_material
            $table->timestamps();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_group_id')->constrained('item_groups')->cascadeOnDelete();
            $table->string('name');
            $table->string('activity_type')->default('offset'); // offset, screen, signage, digital
            $table->string('pricing_mode')->default('fixed'); // fixed, per_sqm, tiered
            $table->decimal('base_price', 12, 2)->default(0);
            $table->json('tiers_json')->nullable(); // [{"min_qty": 100, "price": 5.00}, ...]
            $table->json('default_attributes_json')->nullable();
            $table->decimal('default_wastage_percent', 5, 2)->default(5.00);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
        Schema::dropIfExists('item_groups');
    }
};
