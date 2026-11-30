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
        Schema::create('raw_material_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')
                ->constrained('tenants')
                ->cascadeOnDelete();
            $table->string('name', 100);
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

        Schema::table('raw_materials', function (Blueprint $table) {
            $table->foreignId('raw_material_category_id')
                ->nullable()
                ->after('name')
                ->constrained('raw_material_categories')
                ->nullOnDelete();
        });

        // The categories typed so far become each tenant's list, and every raw material points at its own
        $now = now();
        $typed = DB::table('raw_materials')
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->select('tenant_id', 'category')
            ->get();

        $categoryIds = [];
        foreach ($typed as $row) {
            $name = trim($row->category);
            $key = $row->tenant_id . '|' . mb_strtolower($name);
            if ($name === '' || isset($categoryIds[$key])) continue;

            $categoryIds[$key] = DB::table('raw_material_categories')->insertGetId([
                'tenant_id' => $row->tenant_id,
                'name' => $name,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ($categoryIds as $key => $categoryId) {
            [$tenantId, $name] = explode('|', $key, 2);
            DB::table('raw_materials')
                ->where('tenant_id', $tenantId)
                ->whereRaw('LOWER(TRIM(category)) = ?', [$name])
                ->update(['raw_material_category_id' => $categoryId]);
        }

        Schema::table('raw_materials', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('raw_materials', function (Blueprint $table) {
            $table->string('category', 100)->nullable()->after('name');
        });

        DB::table('raw_materials')
            ->join(
                'raw_material_categories',
                'raw_material_categories.id',
                '=',
                'raw_materials.raw_material_category_id'
            )
            ->update(['raw_materials.category' => DB::raw('raw_material_categories.name')]);

        Schema::table('raw_materials', function (Blueprint $table) {
            $table->dropConstrainedForeignId('raw_material_category_id');
        });

        Schema::dropIfExists('raw_material_categories');
    }
};
