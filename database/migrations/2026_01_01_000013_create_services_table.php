<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')
                ->constrained('businesses')
                ->cascadeOnDelete();
            $table->foreignId('category_id')
                ->nullable()
                ->constrained('categories')
                ->nullOnDelete();

            $table->string('name', 180);
            $table->string('slug', 200);
            $table->string('short_description', 500)->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_paise')->nullable();
            $table->enum('price_type', ['fixed', 'starting_from', 'hourly', 'on_request'])->default('fixed');
            $table->char('currency', 3)->default('INR');
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->boolean('is_available')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['business_id', 'slug'], 'uniq_services_biz_slug');
            $table->index(['business_id', 'is_available', 'sort_order'], 'idx_services_biz_avail_sort');
            $table->fullText(['name', 'short_description', 'description'], 'ft_services_search');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
