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
        Schema::create('customizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')
                ->constrained('tenants')
                ->cascadeOnDelete();
            $table->string('name', 100);
            $table->tinyInteger('charge_type');
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('cost', 12, 2)->nullable();
            $table->text('remarks')->nullable();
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
            $table->index(['tenant_id', 'is_active']);
        });

        foreach (['quotation' => 'quotation_items', 'order' => 'order_items'] as $prefix => $itemTable) {
            Schema::create($prefix . '_item_customizations', function (Blueprint $table) use ($prefix, $itemTable) {
                $table->id();
                $table->foreignId($prefix . '_item_id')
                    ->constrained($itemTable)
                    ->cascadeOnDelete();
                $table->foreignId('customization_id')
                    ->constrained('customizations');
                $table->string('name', 100);
                $table->tinyInteger('charge_type');
                $table->string('details', 255)->nullable();
                $table->decimal('quantity', 14, 3);
                $table->decimal('unit_price', 12, 2);
                $table->decimal('unit_cost', 12, 2)->nullable();
                $table->decimal('amount', 12, 2);
                $table->unsignedInteger('position')->default(0);
                $table->timestamps();
            });

            Schema::table($itemTable, function (Blueprint $table) {
                $table->decimal('customization_total', 12, 2)->default(0)->after('quantity');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['order' => 'order_items', 'quotation' => 'quotation_items'] as $prefix => $itemTable) {
            Schema::dropIfExists($prefix . '_item_customizations');

            Schema::table($itemTable, function (Blueprint $table) {
                $table->dropColumn('customization_total');
            });
        }

        Schema::dropIfExists('customizations');
    }
};
