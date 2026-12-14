<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('categories')
                ->nullOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique('uniq_categories_slug');
            $table->text('description')->nullable();
            $table->string('icon_class', 80)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['parent_id', 'is_active', 'sort_order'], 'idx_categories_parent_active_sort');
            $table->index(['is_featured', 'is_active'], 'idx_categories_featured_active');
            $table->fullText(['name', 'description'], 'ft_categories_search');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
