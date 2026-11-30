<?php

use App\Constants\ProductionOrderConstant;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cost_types', function (Blueprint $table) {
            $table->tinyInteger('kind')->default(1)->after('name'); // 1 = production step, 2 = other cost
        });

        DB::table('cost_types')
            ->where('name', 'LIKE', '%transport%')
            ->update(['kind' => 2]);

        Schema::table('production_orders', function (Blueprint $table) {
            $table->decimal('received_quantity', 14, 3)->default(0)->after('quantity');
            $table->decimal('received_cost', 14, 2)->default(0)->after('unit_cost');
            $table->decimal('returned_material_cost', 14, 2)->default(0)->after('material_cost');
            $table->decimal('loss_cost', 14, 2)->nullable()->after('received_cost');
        });

        Schema::table('recipe_costs', function (Blueprint $table) {
            $table->tinyInteger('type')
                ->default(ProductionOrderConstant::COST_PER_UNIT)
                ->after('cost_type_id');
            $table->foreignId('supplier_id')
                ->nullable()
                ->after('type')
                ->constrained('suppliers');
        });

        Schema::table('production_order_costs', function (Blueprint $table) {
            $table->foreignId('supplier_id')
                ->nullable()
                ->after('cost_type_id')
                ->constrained('suppliers');
            $table->decimal('done_quantity', 14, 3)->nullable()->after('amount');
            $table->date('done_date')->nullable()->after('done_quantity');
            $table->decimal('owed_amount', 14, 2)->nullable()->after('done_date');
        });

        Schema::table('production_order_items', function (Blueprint $table) {
            $table->decimal('returned_quantity', 14, 3)->default(0)->after('quantity');
        });

        Schema::create('production_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')
                ->constrained('tenants')
                ->cascadeOnDelete();
            $table->foreignId('production_order_id')
                ->constrained('production_orders')
                ->cascadeOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_cost', 14, 4);
            $table->decimal('total_cost', 14, 2);
            $table->date('received_date');
            $table->string('reference', 100)->nullable();
            $table->string('remarks')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'production_order_id']);
        });

        Schema::create('production_material_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')
                ->constrained('tenants')
                ->cascadeOnDelete();
            $table->foreignId('production_order_id')
                ->constrained('production_orders')
                ->cascadeOnDelete();
            $table->foreignId('production_order_item_id')
                ->constrained('production_order_items')
                ->cascadeOnDelete();
            $table->foreignId('raw_material_id')
                ->constrained('raw_materials');
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_cost', 14, 4);
            $table->decimal('total_cost', 14, 2);
            $table->date('returned_date');
            $table->string('remarks')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'production_order_id']);
        });

        $completedOrders = DB::table('production_orders')
            ->where('status', '=', ProductionOrderConstant::STATUS_COMPLETED)
            ->get();

        foreach ($completedOrders as $productionOrder) {
            DB::table('production_orders')->where('id', '=', $productionOrder->id)->update([
                'received_quantity' => $productionOrder->quantity,
                'received_cost' => $productionOrder->total_cost ?? 0,
                'loss_cost' => 0,
            ]);

            DB::table('production_receipts')->insert([
                'tenant_id' => $productionOrder->tenant_id,
                'production_order_id' => $productionOrder->id,
                'quantity' => $productionOrder->quantity,
                'unit_cost' => $productionOrder->unit_cost ?? 0,
                'total_cost' => $productionOrder->total_cost ?? 0,
                'received_date' => substr(
                    (string)($productionOrder->completed_at ?? $productionOrder->updated_at),
                    0,
                    10
                ),
                'created_by' => $productionOrder->updated_by,
                'created_at' => $productionOrder->completed_at ?? $productionOrder->updated_at,
                'updated_at' => $productionOrder->completed_at ?? $productionOrder->updated_at,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('production_material_returns');
        Schema::dropIfExists('production_receipts');

        Schema::table('production_order_items', function (Blueprint $table) {
            $table->dropColumn('returned_quantity');
        });

        Schema::table('production_order_costs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
            $table->dropColumn(['done_quantity', 'done_date', 'owed_amount']);
        });

        Schema::table('recipe_costs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
            $table->dropColumn('type');
        });

        Schema::table('production_orders', function (Blueprint $table) {
            $table->dropColumn(['received_quantity', 'received_cost', 'returned_material_cost', 'loss_cost']);
        });

        Schema::table('cost_types', function (Blueprint $table) {
            $table->dropColumn('kind');
        });
    }
};
