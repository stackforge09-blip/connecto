<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('state_id')
                ->constrained('states')
                ->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140);
            $table->string('district_name', 120)->nullable();
            $table->string('std_code', 10)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_major')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['state_id', 'slug'], 'uniq_cities_state_slug');
            $table->index(['state_id', 'is_active', 'is_major'], 'idx_cities_state_active_major');
            $table->index(['is_active', 'name'], 'idx_cities_active_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cities');
    }
};
