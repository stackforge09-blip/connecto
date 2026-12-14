<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('states', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique('uniq_states_slug');
            $table->string('iso_code', 5)->unique('uniq_states_iso_code');
            $table->char('tin_code', 2)->nullable()->unique('uniq_states_tin_code');
            $table->enum('type', ['state', 'union_territory'])->default('state');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order', 'name'], 'idx_states_active_sort');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('states');
    }
};
