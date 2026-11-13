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
        // The weighted average unit cost of what is in stock
        Schema::table('product_variants', function (Blueprint $table) {
            $table->decimal('average_cost', 14, 4)->default(0)->after('compare_at_price');
        });

        Schema::table('raw_materials', function (Blueprint $table) {
            $table->decimal('average_cost', 14, 4)->default(0)->after('stock_quantity');
        });

        // The unit cost each movement moved stock at
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->decimal('unit_cost', 14, 4)->nullable()->after('balance_after');
        });

        Schema::table('raw_material_movements', function (Blueprint $table) {
            $table->decimal('unit_cost', 14, 4)->nullable()->after('balance_after');
        });

        // unit_cost after the purchase discount and delivery fee are shared out, set on receive
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->decimal('landed_cost', 14, 4)->nullable()->after('line_total');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropColumn('landed_cost');
        });

        Schema::table('raw_material_movements', function (Blueprint $table) {
            $table->dropColumn('unit_cost');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn('unit_cost');
        });

        Schema::table('raw_materials', function (Blueprint $table) {
            $table->dropColumn('average_cost');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn('average_cost');
        });
    }
};
