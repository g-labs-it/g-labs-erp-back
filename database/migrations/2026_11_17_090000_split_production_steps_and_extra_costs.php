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
        Schema::create('production_order_extra_costs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_order_id')
                ->constrained('production_orders')
                ->cascadeOnDelete();
            $table->string('description');
            $table->decimal('amount', 14, 2);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        $otherTypes = DB::table('cost_types')->where('kind', '=', 2)->pluck('name', 'id');

        $orderLines = DB::table('production_order_costs')
            ->whereIn('cost_type_id', $otherTypes->keys())
            ->orderBy('production_order_id')
            ->orderBy('position')
            ->get();

        foreach ($orderLines as $line) {
            $position = DB::table('production_order_extra_costs')
                ->where('production_order_id', '=', $line->production_order_id)
                ->count();

            DB::table('production_order_extra_costs')->insert([
                'production_order_id' => $line->production_order_id,
                'description' => trim(
                    $otherTypes[$line->cost_type_id] . ($line->description ? ' - ' . $line->description : '')
                ),
                'amount' => $line->amount,
                'position' => $position,
                'created_at' => $line->created_at,
                'updated_at' => $line->updated_at,
            ]);
        }

        DB::table('production_order_costs')->whereIn('id', $orderLines->pluck('id'))->delete();
        DB::table('recipe_costs')->whereIn('cost_type_id', $otherTypes->keys())->delete();

        Schema::table('cost_types', function (Blueprint $table) {
            $table->dropColumn('kind');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cost_types', function (Blueprint $table) {
            $table->tinyInteger('kind')->default(1)->after('name');
        });

        Schema::dropIfExists('production_order_extra_costs');
    }
};
