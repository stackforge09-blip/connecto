<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')
                ->constrained('businesses')
                ->cascadeOnDelete();
            $table->foreignId('category_id')
                ->constrained('categories')
                ->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['business_id', 'category_id'], 'uniq_business_category');
            $table->index(['category_id', 'is_primary', 'business_id'], 'idx_biz_cat_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_category');
    }
};
