<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 60)->default('general');
            $table->string('key', 100)->unique('uniq_platform_settings_key');
            $table->text('value')->nullable();
            $table->string('value_type', 30)->default('string');
            $table->string('description', 255)->nullable();
            $table->boolean('is_public')->default(false);
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['group', 'is_public'], 'idx_platform_settings_group_public');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
    }
};
