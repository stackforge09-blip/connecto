<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('localities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')
                ->constrained('cities')
                ->cascadeOnDelete();
            $table->string('name', 140);
            $table->string('slug', 160);
            $table->char('pincode', 6)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['city_id', 'slug'], 'uniq_localities_city_slug');
            $table->index(['city_id', 'pincode'], 'idx_localities_city_pincode');
            $table->index(['pincode', 'is_active'], 'idx_localities_pincode_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('localities');
    }
};
