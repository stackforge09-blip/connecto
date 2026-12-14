<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')
                ->constrained('businesses')
                ->cascadeOnDelete();
            $table->foreignId('submitted_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->enum('document_type', [
                'gst_certificate',
                'udyam_aadhaar',
                'shop_act',
                'pan_card',
                'fssai',
                'other',
            ]);
            $table->string('document_number', 80);
            $table->string('document_path', 255);
            $table->enum('status', ['pending', 'under_review', 'approved', 'rejected', 'expired'])
                ->default('pending');
            $table->text('reviewer_notes')->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->timestamp('submitted_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'status'], 'idx_verifications_biz_status');
            $table->index(['status', 'submitted_at'], 'idx_verifications_status_submitted');
            $table->index(['reviewed_by', 'reviewed_at'], 'idx_verifications_reviewer');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_verifications');
    }
};
