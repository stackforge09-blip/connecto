<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')
                ->constrained('businesses')
                ->cascadeOnDelete();
            $table->foreignId('subscription_id')
                ->constrained('subscriptions')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('gateway', 50);
            $table->string('gateway_order_id', 120)->nullable();
            $table->string('gateway_payment_id', 120)->nullable()->unique('uniq_payments_gateway_payment_id');
            $table->string('gateway_signature', 255)->nullable();
            $table->string('idempotency_key', 100)->unique('uniq_payments_idempotency');

            $table->unsignedBigInteger('amount_paise');
            $table->unsignedBigInteger('tax_paise')->default(0);
            $table->unsignedBigInteger('total_paise');
            $table->char('currency', 3)->default('INR');

            $table->enum('status', ['pending', 'authorized', 'captured', 'failed', 'refunded'])
                ->default('pending');
            $table->string('payment_method', 50)->nullable();
            $table->string('upi_vpa', 120)->nullable();
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('failure_code', 80)->nullable();
            $table->string('failure_reason', 500)->nullable();
            $table->json('gateway_payload')->nullable();
            $table->timestamps();

            $table->index(['subscription_id', 'status', 'is_verified'], 'idx_payments_sub_status_verified');
            $table->index(['business_id', 'status', 'paid_at'], 'idx_payments_biz_status_paid');
            $table->index(['gateway', 'gateway_order_id'], 'idx_payments_gateway_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
