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
        Schema::create('production_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')
                ->constrained('tenants')
                ->cascadeOnDelete();
            $table->string('code');
            $table->foreignId('product_variant_id')
                ->constrained('product_variants');
            $table->foreignId('order_id')
                ->nullable()
                ->constrained('orders')
                ->nullOnDelete();
            $table->tinyInteger('status')->default(1);
            $table->decimal('quantity', 14, 3);
            $table->date('planned_date')->nullable();
            // Filled in as the order moves: raw materials at the cost they were issued, the cost
            // lines and extra costs for the whole batch, and what one finished unit cost
            $table->decimal('material_cost', 14, 2)->nullable();
            $table->decimal('other_cost', 14, 2)->default(0);
            $table->decimal('total_cost', 14, 2)->nullable();
            $table->decimal('unit_cost', 14, 4)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'product_variant_id']);
        });

        // Raw materials the batch uses (in total, not per unit)
        Schema::create('production_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_order_id')
                ->constrained('production_orders')
                ->cascadeOnDelete();
            $table->foreignId('raw_material_id')
                ->constrained('raw_materials');
            $table->decimal('quantity', 14, 3);
            // Average cost of the raw material when it was issued
            $table->decimal('unit_cost', 14, 4)->nullable();
            $table->decimal('total_cost', 14, 2)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        // What else the batch costs: the recipe's cost lines (an amount per unit times the
        // quantity) and extra costs for this batch only (one amount)
        Schema::create('production_order_costs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_order_id')
                ->constrained('production_orders')
                ->cascadeOnDelete();
            $table->foreignId('cost_type_id')
                ->constrained('cost_types');
            $table->tinyInteger('type');
            $table->string('description')->nullable();
            // Per unit for a cost line, null for an extra cost
            $table->decimal('unit_amount', 12, 2)->nullable();
            $table->decimal('amount', 14, 2);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('production_order_costs');
        Schema::dropIfExists('production_order_items');
        Schema::dropIfExists('production_orders');
    }
};
