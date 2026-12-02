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
            $table->string('order_number')->unique();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('activity_type')->default('offset'); // offset, screen, signage, digital
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('width_m', 8, 2)->nullable();
            $table->decimal('height_m', 8, 2)->nullable();
            $table->decimal('area_sqm', 10, 2)->nullable();
            $table->json('attributes_json')->nullable();
            $table->text('notes')->nullable();

            $table->unsignedTinyInteger('stage')->default(1)->index(); // 1..9
            $table->decimal('estimated_price', 12, 2)->default(0);
            $table->decimal('final_price', 12, 2)->default(0);
            $table->decimal('required_down_payment', 12, 2)->default(0);
            $table->decimal('down_payment_paid', 12, 2)->default(0);
            $table->boolean('credit_exception')->default(false);
            $table->foreignId('credit_exception_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('specs_locked')->default(false);
            $table->decimal('wastage_percent', 5, 2)->default(0);

            $table->string('proof_status')->default('none'); // none, pending, approved, revision_requested
            $table->text('proof_notes')->nullable();
            $table->string('design_file_path')->nullable();
            $table->string('design_file_name')->nullable();
            $table->string('proof_file_path')->nullable();
            $table->string('proof_file_name')->nullable();

            $table->string('delivery_address')->nullable();
            $table->timestamp('scheduled_delivery_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->string('invoice_number')->nullable();
            $table->timestamp('invoiced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_stage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('from_stage')->nullable();
            $table->unsignedTinyInteger('to_stage');
            $table->string('action');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('order_change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('description');
            $table->decimal('extra_cost', 12, 2)->default(0);
            $table->string('status')->default('pending'); // pending, approved, rejected
            $table->timestamps();
        });

        Schema::create('outsource_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
            $table->string('task_name'); // تكسير، سلوفان، زنكات، قص ليزر، تركيب
            $table->decimal('cost', 12, 2)->default(0);
            $table->string('status')->default('pending'); // pending, in_progress, completed
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outsource_jobs');
        Schema::dropIfExists('order_change_requests');
        Schema::dropIfExists('order_stage_logs');
        Schema::dropIfExists('orders');
    }
};
