<?php

use App\Constants\TenantConstant;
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
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique()->index();
            $table->string('slug')->unique()->index();
            $table->string('name');
            $table->string('email')->nullable();
            $table->json('phone')->nullable();
            $table->string('logo')->nullable();
            $table->string('city')->nullable();
            $table->string('address')->nullable();
            $table->string('subscription_plan');
            $table->string('status')->default(TenantConstant::STATUS_ACTIVE)->index();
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
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
