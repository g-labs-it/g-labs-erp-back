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
        Schema::table('production_order_costs', function (Blueprint $table) {
            $table->decimal('quantity', 14, 3)->nullable()->after('unit_amount');
        });

        // Existing per-unit lines cover the whole batch, as they were costed
        DB::table('production_order_costs')
            ->join('production_orders', 'production_orders.id', '=', 'production_order_costs.production_order_id')
            ->where('production_order_costs.type', '=', ProductionOrderConstant::COST_PER_UNIT)
            ->update(['production_order_costs.quantity' => DB::raw('production_orders.quantity')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('production_order_costs', function (Blueprint $table) {
            $table->dropColumn('quantity');
        });
    }
};
