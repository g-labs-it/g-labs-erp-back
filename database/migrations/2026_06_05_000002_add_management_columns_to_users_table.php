<?php

use App\Constants\UserConstant;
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
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->text('address')->nullable()->after('phone');
            $table->string('profile_picture')->nullable()->after('remember_token');
            $table->string('status')->default(UserConstant::STATUS_PENDING)->after('profile_picture');
            $table->string('role')->nullable()->after('status');
            $table->foreignId('created_by')
                ->nullable()
                ->after('role')
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('updated_by')
                ->nullable()
                ->after('created_by')
                ->constrained('users')
                ->nullOnDelete();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropColumn(['phone', 'address', 'profile_picture', 'status', 'role', 'created_by', 'updated_by']);
            $table->dropSoftDeletes();
        });
    }
};
