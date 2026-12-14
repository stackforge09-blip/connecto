<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('moderation_cases', function (Blueprint $table) {
            $table->id();
            $table->string('moderatable_type', 120);
            $table->unsignedBigInteger('moderatable_id');
            $table->foreignId('reported_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->enum('reason', [
                'spam',
                'fake_listing',
                'inappropriate_content',
                'duplicate',
                'policy_violation',
                'verification_audit',
                'other',
            ]);
            $table->text('description')->nullable();
            $table->enum('status', ['open', 'in_review', 'approved', 'rejected', 'escalated', 'resolved'])
                ->default('open');
            $table->enum('decision', [
                'none',
                'no_action',
                'warning',
                'content_removed',
                'listing_suspended',
                'listing_restored',
            ])->default('none');
            $table->text('decision_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['moderatable_type', 'moderatable_id'], 'idx_moderation_morph');
            $table->index(['status', 'created_at'], 'idx_moderation_status_created');
            $table->index(['assigned_to', 'status'], 'idx_moderation_assigned_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moderation_cases');
    }
};
