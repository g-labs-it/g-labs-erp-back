<?php

use App\Constants\OrderConstant;
use App\Constants\SupplierBillConstant;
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
        Schema::create('supplier_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')
                ->constrained('tenants')
                ->cascadeOnDelete();
            $table->foreignId('supplier_id')
                ->constrained('suppliers');
            $table->string('code', 20);
            $table->date('bill_date');
            $table->tinyInteger('status')->default(SupplierBillConstant::STATUS_ACTIVE);
            $table->decimal('total', 14, 2)->default(0);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->tinyInteger('payment_status')->default(OrderConstant::PAYMENT_STATUS_UNPAID);
            $table->text('remarks')->nullable();
            $table->timestamp('cancelled_at')->nullable();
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
            $table->index(['tenant_id', 'supplier_id']);
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('supplier_bill_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')
                ->constrained('tenants')
                ->cascadeOnDelete();
            $table->foreignId('supplier_bill_id')
                ->constrained('supplier_bills')
                ->cascadeOnDelete();
            $table->decimal('amount', 14, 2);
            $table->tinyInteger('payment_method');
            $table->string('reference', 100)->nullable();
            $table->string('description')->nullable();
            $table->date('paid_at');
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

            $table->index(['tenant_id', 'supplier_bill_id']);
        });

        Schema::table('production_order_costs', function (Blueprint $table) {
            $table->foreignId('supplier_bill_id')
                ->nullable()
                ->after('owed_amount')
                ->constrained('supplier_bills')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('production_order_costs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_bill_id');
        });

        Schema::dropIfExists('supplier_bill_payments');
        Schema::dropIfExists('supplier_bills');
    }
};
