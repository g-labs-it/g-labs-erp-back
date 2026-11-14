<?php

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
        // The tenant's own names for what it costs to make something besides raw materials
        // (labour, cutting, printing, packing...)
        Schema::create('cost_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')
                ->constrained('tenants')
                ->cascadeOnDelete();
            $table->string('name');
            $table->tinyInteger('is_active')->default(1);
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

            $table->index(['tenant_id', 'name']);
        });

        // What each of those costs for one unit of a recipe's product
        Schema::create('recipe_costs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')
                ->constrained('recipes')
                ->cascadeOnDelete();
            $table->foreignId('cost_type_id')
                ->constrained('cost_types');
            $table->decimal('amount', 12, 2);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        // Move each recipe's labour cost onto a "Labour" cost line
        $recipes = DB::table('recipes')->where('labour_cost', '>', 0)->get(['id', 'tenant_id', 'labour_cost']);
        $labourTypeIds = [];

        foreach ($recipes as $recipe) {
            if (!isset($labourTypeIds[$recipe->tenant_id])) {
                $labourTypeIds[$recipe->tenant_id] = DB::table('cost_types')->insertGetId([
                    'tenant_id' => $recipe->tenant_id,
                    'name' => 'Labour',
                    'is_active' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('recipe_costs')->insert([
                'recipe_id' => $recipe->id,
                'cost_type_id' => $labourTypeIds[$recipe->tenant_id],
                'amount' => $recipe->labour_cost,
                'position' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('recipes', function (Blueprint $table) {
            $table->dropColumn('labour_cost');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('recipes', function (Blueprint $table) {
            $table->decimal('labour_cost', 12, 2)->default(0)->after('product_variant_id');
        });

        // Fold every cost line back into the single labour cost
        $totals = DB::table('recipe_costs')
            ->select('recipe_id', DB::raw('SUM(amount) AS total'))
            ->groupBy('recipe_id')
            ->get();

        foreach ($totals as $total) {
            DB::table('recipes')->where('id', '=', $total->recipe_id)->update(['labour_cost' => $total->total]);
        }

        Schema::dropIfExists('recipe_costs');
        Schema::dropIfExists('cost_types');
    }
};
