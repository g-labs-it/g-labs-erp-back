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
        Schema::table('tenant_settings', function (Blueprint $table) {
            $table->text('invoice_bank_details')->nullable()->after('timezone');
            $table->text('invoice_terms')->nullable()->after('invoice_bank_details');
            $table->string('invoice_color', 7)->nullable()->after('invoice_terms');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenant_settings', function (Blueprint $table) {
            $table->dropColumn(['invoice_bank_details', 'invoice_terms', 'invoice_color']);
        });
    }
};
