<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('primary_category_id')
                ->nullable()
                ->constrained('categories')
                ->nullOnDelete();
            $table->foreignId('state_id')
                ->constrained('states')
                ->restrictOnDelete();
            $table->foreignId('city_id')
                ->constrained('cities')
                ->restrictOnDelete();
            $table->foreignId('locality_id')
                ->nullable()
                ->constrained('localities')
                ->nullOnDelete();

            $table->string('name', 180);
            $table->string('slug', 200)->unique('uniq_businesses_slug');
            $table->string('tagline', 255)->nullable();
            $table->text('description')->nullable();

            $table->string('primary_phone', 20);
            $table->string('secondary_phone', 20)->nullable();
            $table->string('whatsapp_number', 20)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('website_url', 255)->nullable();

            $table->string('address_line_1', 255);
            $table->string('address_line_2', 255)->nullable();
            $table->string('landmark', 180)->nullable();
            $table->char('pincode', 6);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->string('gst_number', 15)->nullable()->unique('uniq_businesses_gst');
            $table->unsignedSmallInteger('established_year')->nullable();
            $table->json('business_hours')->nullable();

            // Premium feature fields (gated by verified paid entitlement)
            $table->string('microsite_slug', 120)->nullable()->unique('uniq_businesses_microsite_slug');
            $table->json('microsite_settings')->nullable();
            $table->string('upi_id', 120)->nullable();
            $table->string('upi_display_name', 150)->nullable();
            $table->boolean('digital_card_enabled')->default(false);

            $table->enum('status', ['draft', 'pending_review', 'published', 'suspended', 'archived'])
                ->default('draft');
            $table->enum('verification_status', ['unverified', 'pending', 'verified', 'rejected'])
                ->default('unverified');
            $table->timestamp('verified_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->decimal('average_rating', 3, 2)->default(0.00);
            $table->unsignedInteger('total_reviews')->default(0);
            $table->unsignedBigInteger('views_count')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['city_id', 'primary_category_id', 'status'], 'idx_businesses_city_cat_status');
            $table->index(['state_id', 'city_id', 'locality_id'], 'idx_businesses_location');
            $table->index(['owner_id', 'status'], 'idx_businesses_owner_status');
            $table->index(['verification_status', 'status', 'is_featured'], 'idx_businesses_verif_status_feat');
            $table->index(['pincode', 'status'], 'idx_businesses_pincode_status');
            $table->fullText(['name', 'tagline', 'description'], 'ft_businesses_search');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
