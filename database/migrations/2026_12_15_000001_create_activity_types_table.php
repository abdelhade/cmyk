<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // ربط الأصناف والمجموعات بجدول activity_types
        Schema::table('items', function (Blueprint $table) {
            $table->foreignId('activity_type_id')->nullable()->constrained('activity_types')->nullOnDelete();
        });

        Schema::table('item_groups', function (Blueprint $table) {
            $table->foreignId('activity_type_id')->nullable()->constrained('activity_types')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('item_groups', function (Blueprint $table) {
            $table->dropForeign(['activity_type_id']);
            $table->dropColumn('activity_type_id');
        });
        Schema::table('items', function (Blueprint $table) {
            $table->dropForeign(['activity_type_id']);
            $table->dropColumn('activity_type_id');
        });
        Schema::dropIfExists('activity_types');
    }
};
