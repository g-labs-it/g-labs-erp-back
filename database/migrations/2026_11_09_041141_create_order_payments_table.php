<?php

use App\Constants\OrderPaymentConstant;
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
        Schema::create('order_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')
                ->constrained('tenants')
                ->cascadeOnDelete();
            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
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
            $table->index(['tenant_id', 'order_id']);
        });

        // Orders saved before payments were recorded keep their paid amount as one payment
        DB::table('orders')
            ->where('paid_amount', '>', 0)
            ->orderBy('id')
            ->each(function ($order) {
                DB::table('order_payments')->insert([
                    'tenant_id' => $order->tenant_id,
                    'order_id' => $order->id,
                    'amount' => $order->paid_amount,
                    'payment_method' => OrderPaymentConstant::METHOD_CASH,
                    'description' => 'Recorded before order payments were added',
                    'paid_at' => substr((string)$order->created_at, 0, 10),
                    'created_by' => $order->created_by,
                    'created_at' => $order->created_at,
                    'updated_at' => $order->created_at,
                ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_payments');
    }
};
