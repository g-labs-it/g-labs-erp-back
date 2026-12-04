<?php

use App\Constants\ProductBatchConstant;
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
        Schema::create('product_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')
                ->constrained('tenants')
                ->cascadeOnDelete();
            $table->foreignId('product_variant_id')
                ->constrained('product_variants')
                ->cascadeOnDelete();
            $table->string('code', 20);
            $table->tinyInteger('origin');
            $table->foreignId('production_order_id')
                ->nullable()
                ->constrained('production_orders')
                ->nullOnDelete();
            $table->foreignId('purchase_item_id')
                ->nullable()
                ->constrained('purchase_items')
                ->nullOnDelete();
            $table->decimal('quantity', 14, 3)->default(0);
            $table->decimal('quantity_left', 14, 3)->default(0);
            $table->decimal('unit_cost', 14, 4)->default(0);
            $table->dateTime('received_at');
            $table->foreignId('merged_into_id')
                ->nullable()
                ->constrained('product_batches')
                ->nullOnDelete();
            $table->dateTime('merged_at')->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'code']);
            $table->index(['product_variant_id', 'quantity_left']);
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('product_batch_id')
                ->nullable()
                ->after('product_variant_id')
                ->constrained('product_batches')
                ->nullOnDelete();
        });

        $now = now();
        $variants = DB::table('product_variants')
            ->where('stock_quantity', '>', 0)
            ->orderBy('tenant_id')
            ->orderBy('id')
            ->get(['id', 'tenant_id', 'stock_quantity', 'average_cost']);

        $numbers = [];
        foreach ($variants as $variant) {
            $numbers[$variant->tenant_id] = ($numbers[$variant->tenant_id] ?? 0) + 1;

            DB::table('product_batches')->insert([
                'tenant_id' => $variant->tenant_id,
                'product_variant_id' => $variant->id,
                'code' => ProductBatchConstant::CODE_PREFIX . '-'
                    . str_pad($numbers[$variant->tenant_id], 5, '0', STR_PAD_LEFT),
                'origin' => ProductBatchConstant::ORIGIN_OPENING,
                'quantity' => $variant->stock_quantity,
                'quantity_left' => $variant->stock_quantity,
                'unit_cost' => $variant->average_cost ?? 0,
                'received_at' => $now,
                'remarks' => 'Stock held when batches started',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_batch_id');
        });

        Schema::dropIfExists('product_batches');
    }
};
