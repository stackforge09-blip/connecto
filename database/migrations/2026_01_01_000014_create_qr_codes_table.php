<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qr_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')
                ->constrained('businesses')
                ->cascadeOnDelete();
            $table->string('code_token', 64)->unique('uniq_qr_codes_token');
            $table->enum('type', ['microsite', 'digital_card', 'upi_payment', 'catalog'])->default('microsite');
            $table->string('target_url', 500);
            $table->string('upi_uri', 500)->nullable();
            $table->string('label', 120)->nullable();
            $table->string('svg_path', 255)->nullable();
            $table->unsignedBigInteger('scan_count')->default(0);
            $table->timestamp('last_scanned_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['business_id', 'type', 'is_active'], 'idx_qr_codes_biz_type_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_codes');
    }
};
