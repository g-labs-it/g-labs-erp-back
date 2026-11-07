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
        Schema::table('orders', function (Blueprint $table) {
            // Set once the parcel is booked with the courier (e.g. Fardar Express)
            $table->string('courier_waybill', 100)->nullable()->after('package_weight');
            $table->timestamp('courier_booked_at')->nullable()->after('courier_waybill');
            $table->index(['tenant_id', 'courier_waybill']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'courier_waybill']);
            $table->dropColumn(['courier_waybill', 'courier_booked_at']);
        });
    }
};
