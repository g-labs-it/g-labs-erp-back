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
        Schema::table('products', function (Blueprint $table) {
            $table->tinyInteger('is_purchasable')->default(1)->after('name');
            $table->tinyInteger('is_manufacturable')->default(0)->after('is_purchasable');
        });

        DB::table('products')->update([
            'is_purchasable' => DB::raw('CASE WHEN type = 2 THEN 0 ELSE 1 END'),
            'is_manufacturable' => DB::raw('CASE WHEN type = 2 THEN 1 ELSE 0 END'),
        ]);

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'type']);
            $table->dropColumn('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->tinyInteger('type')->default(1)->after('name');
            $table->index(['tenant_id', 'type']);
        });

        DB::table('products')->update([
            'type' => DB::raw('CASE WHEN is_purchasable = 0 AND is_manufacturable = 1 THEN 2 ELSE 1 END'),
        ]);

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['is_purchasable', 'is_manufacturable']);
        });
    }
};
