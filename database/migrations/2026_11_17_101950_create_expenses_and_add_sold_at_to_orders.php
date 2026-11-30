<?php

use App\Constants\OrderConstant;
use App\Constants\StockMovementConstant;
use App\Constants\TenantSettingConstant;
use App\Models\Order;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->date('sold_at')->nullable()->after('cod_amount');
            $table->index(['tenant_id', 'sold_at']);
        });

        $orders = DB::table('orders')
            ->whereIn('status', array_merge(OrderConstant::STOCK_HOLDING_STATUSES, [OrderConstant::STATUS_RETURNED]))
            ->get(['id', 'created_at']);

        foreach ($orders as $order) {
            $soldAt = DB::table('stock_movements')
                ->where('reference_type', '=', Order::class)
                ->where('reference_id', '=', $order->id)
                ->where('type', '=', StockMovementConstant::TYPE_SALE)
                ->min('created_at') ?? $order->created_at;

            DB::table('orders')->where('id', '=', $order->id)->update([
                'sold_at' => Carbon::parse($soldAt, 'UTC')
                    ->setTimezone(TenantSettingConstant::DEFAULT_TIMEZONE)
                    ->toDateString(),
            ]);
        }

        Schema::create('expense_categories', function (Blueprint $table) {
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

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')
                ->constrained('tenants')
                ->cascadeOnDelete();
            $table->foreignId('expense_category_id')
                ->constrained('expense_categories')
                ->restrictOnDelete();
            $table->date('expense_date');
            $table->decimal('amount', 14, 2);
            $table->tinyInteger('payment_method');
            $table->string('reference', 100)->nullable();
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

            $table->index(['tenant_id', 'expense_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'sold_at']);
            $table->dropColumn('sold_at');
        });
    }
};
