<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')
                ->constrained('businesses')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('product_id')
                ->nullable()
                ->constrained('products')
                ->nullOnDelete();
            $table->foreignId('service_id')
                ->nullable()
                ->constrained('services')
                ->nullOnDelete();

            $table->string('sender_name', 120);
            $table->string('sender_phone', 20);
            $table->string('sender_email', 150)->nullable();
            $table->string('subject', 200)->nullable();
            $table->text('message');
            $table->enum('source', ['directory', 'microsite', 'qr_code', 'digital_card', 'whatsapp'])
                ->default('directory');
            $table->enum('status', ['new', 'contacted', 'qualified', 'converted', 'closed', 'spam'])
                ->default('new');
            $table->text('owner_notes')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['business_id', 'status', 'created_at'], 'idx_inquiries_biz_status_created');
            $table->index(['user_id', 'created_at'], 'idx_inquiries_user_created');
            $table->index(['sender_phone'], 'idx_inquiries_sender_phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiries');
    }
};
