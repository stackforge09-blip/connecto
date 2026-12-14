<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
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
            $table->string('sku', 80)->nullable();
            $table->string('short_description', 500)->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_paise')->default(0);
            $table->unsignedBigInteger('compare_at_price_paise')->nullable();
            $table->char('currency', 3)->default('INR');
            $table->string('unit', 40)->nullable();
            $table->string('image_path', 255)->nullable();
            $table->boolean('is_available')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['business_id', 'slug'], 'uniq_products_biz_slug');
            $table->unique(['business_id', 'sku'], 'uniq_products_biz_sku');
            $table->index(['business_id', 'is_available', 'sort_order'], 'idx_products_biz_avail_sort');
            $table->fullText(['name', 'short_description', 'description'], 'ft_products_search');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
