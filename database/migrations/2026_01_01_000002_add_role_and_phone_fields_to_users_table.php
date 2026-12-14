<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')
                ->nullable()
                ->after('id')
                ->constrained('roles')
                ->nullOnDelete();
            $table->string('phone', 20)->nullable()->after('email');
            $table->timestamp('phone_verified_at')->nullable()->after('email_verified_at');
            $table->enum('status', ['active', 'suspended', 'inactive'])->default('active')->after('password');
            $table->timestamp('last_login_at')->nullable()->after('remember_token');
            $table->softDeletes();

            $table->unique('phone', 'uniq_users_phone');
            $table->index(['role_id', 'status'], 'idx_users_role_status');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropUnique('uniq_users_phone');
            $table->dropIndex('idx_users_role_status');
            $table->dropSoftDeletes();
            $table->dropColumn([
                'role_id',
                'phone',
                'phone_verified_at',
                'status',
                'last_login_at',
            ]);
        });
    }
};
