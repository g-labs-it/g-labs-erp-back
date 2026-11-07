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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')
                ->constrained('tenants')
                ->cascadeOnDelete();
            $table->foreignId('customer_id')
                ->constrained('customers');
            $table->string('code');
            $table->tinyInteger('status');
            // Delivery details are copied from the customer so later customer edits don't change past orders
            $table->string('recipient_name');
            $table->string('recipient_phone', 10);
            $table->string('recipient_phone_other', 10)->nullable();
            $table->text('delivery_address');
            $table->string('city')->nullable();
            $table->date('delivery_date')->nullable();
            $table->tinyInteger('payment_method');
            $table->tinyInteger('payment_status');
            $table->decimal('subtotal', 12, 2)->default(0);
            // The order discount as entered (an amount or a percentage of the subtotal) and the amount it comes to
            $table->tinyInteger('discount_type')->default(1);
            $table->decimal('discount_value', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('delivery_fee', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            // What the courier collects on delivery: total minus any advance, zero for prepaid orders
            $table->decimal('cod_amount', 12, 2)->default(0);
            $table->text('remarks')->nullable();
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

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();
            $table->foreignId('product_variant_id')
                ->constrained('product_variants');
            // Snapshot of what was sold, kept even if the product is renamed or the variant removed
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

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();
            $table->tinyInteger('from_status')->nullable();
            $table->tinyInteger('to_status');
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
