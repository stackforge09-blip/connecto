<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique('uniq_membership_plans_code');
            $table->string('name', 120);
            $table->string('slug', 140)->unique('uniq_membership_plans_slug');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_paise')->default(0);
            $table->char('currency', 3)->default('INR');
            $table->enum('billing_cycle', ['lifetime', 'yearly'])->default('yearly');
            $table->unsignedInteger('duration_days')->nullable();
            $table->json('features');
            $table->boolean('is_paid')->default(false);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'is_paid', 'sort_order'], 'idx_plans_active_paid_sort');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_plans');
    }
};
