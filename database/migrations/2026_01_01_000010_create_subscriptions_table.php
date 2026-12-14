<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')
                ->constrained('businesses')
                ->cascadeOnDelete();
            $table->foreignId('membership_plan_id')
                ->constrained('membership_plans')
                ->restrictOnDelete();

            $table->enum('status', ['pending', 'active', 'expired', 'cancelled', 'failed'])
                ->default('pending');

            // Enforces at most ONE current active entitlement per business at the DB level
            // while allowing unlimited historical (expired/cancelled/failed/pending) rows.
            $table->unsignedBigInteger('active_business_id')
                ->nullable()
                ->unique('uniq_subscriptions_active_business');

            $table->unsignedBigInteger('amount_paise')->default(0);
            $table->char('currency', 3)->default('INR');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason', 500)->nullable();
            $table->boolean('auto_renew')->default(false);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'status', 'ends_at'], 'idx_subscriptions_biz_status_ends');
            $table->index(['membership_plan_id', 'status'], 'idx_subscriptions_plan_status');
            $table->index(['status', 'ends_at'], 'idx_subscriptions_status_ends');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
