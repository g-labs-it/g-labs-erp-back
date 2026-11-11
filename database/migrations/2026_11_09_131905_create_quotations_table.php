<?php

use App\Constants\QuotationConstant;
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
        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')
                ->constrained('tenants')
                ->cascadeOnDelete();
            $table->foreignId('customer_id')
                ->constrained('customers');
            $table->string('code', 20);
            $table->tinyInteger('status')->default(QuotationConstant::STATUS_DRAFT);
            $table->date('valid_until')->nullable();
            // Sum of line totals
            $table->decimal('subtotal', 12, 2)->default(0);
            // The quotation discount as entered (an amount or a percentage of subtotal) and the amount it comes to
            $table->tinyInteger('discount_type')->default(1);
            $table->decimal('discount_value', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('delivery_fee', 12, 2)->default(0);
            // subtotal - discount + delivery_fee
            $table->decimal('total', 12, 2)->default(0);
            $table->text('remarks')->nullable();
            // The order it was converted to
            $table->foreignId('order_id')
                ->nullable()
                ->unique()
                ->constrained('orders')
                ->nullOnDelete();
            $table->timestamp('converted_at')->nullable();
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
        });

        Schema::create('quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')
                ->constrained('quotations')
                ->cascadeOnDelete();
            $table->foreignId('product_variant_id')
                ->constrained('product_variants');
            // Snapshot of what was quoted, kept even if the product is renamed or the variant removed
            $table->string('product_name');
            $table->string('variant_name')->nullable();
            $table->string('sku', 100);
            $table->tinyInteger('price_type');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('quantity', 14, 3);
            // The line discount as entered (an amount or a percentage of price x quantity) and the amount it comes to
            $table->tinyInteger('discount_type')->default(1);
            $table->decimal('discount_value', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            // unit_price x quantity - discount
            $table->decimal('line_total', 12, 2);
            $table->text('remarks')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quotation_items');
        Schema::dropIfExists('quotations');
    }
};
