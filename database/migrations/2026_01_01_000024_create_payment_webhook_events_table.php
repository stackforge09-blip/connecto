<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 50)->default('razorpay');
            $table->string('event_id', 160)->unique();
            $table->string('event_type', 120);
            $table->string('status', 20)->default('received');
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->text('processing_error')->nullable();
            $table->timestamps();
            $table->index(['gateway', 'event_type']);
        });
    }

    public function down(): void { Schema::dropIfExists('payment_webhook_events'); }
};
