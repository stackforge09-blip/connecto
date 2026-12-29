<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'idx_businesses_status_created');
            $table->index(['status', 'is_featured', 'average_rating'], 'idx_businesses_status_feat_rating');
            $table->index(['status', 'latitude', 'longitude'], 'idx_businesses_status_lat_lng');
            $table->index(['locality_id', 'status'], 'idx_businesses_locality_status');
        });

        Schema::table('services', function (Blueprint $table) {
            $table->index(['is_available', 'is_featured', 'name'], 'idx_services_avail_feat_name');
        });

        Schema::table('cities', function (Blueprint $table) {
            $table->index(['slug', 'is_active'], 'idx_cities_slug_active');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->index(['active_business_id', 'membership_plan_id', 'ends_at'], 'idx_subscriptions_active_plan_ends');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropIndex('idx_subscriptions_active_plan_ends');
        });

        Schema::table('cities', function (Blueprint $table) {
            $table->dropIndex('idx_cities_slug_active');
        });

        Schema::table('services', function (Blueprint $table) {
            $table->dropIndex('idx_services_avail_feat_name');
        });

        // MySQL drops its implicit locality_id index once idx_businesses_locality_status can serve
        // the foreign key, so restore one before removing the composite index.
        if (! Schema::hasIndex('businesses', 'businesses_locality_id_foreign')) {
            Schema::table('businesses', function (Blueprint $table) {
                $table->index('locality_id', 'businesses_locality_id_foreign');
            });
        }

        Schema::table('businesses', function (Blueprint $table) {
            $table->dropIndex('idx_businesses_status_created');
            $table->dropIndex('idx_businesses_status_feat_rating');
            $table->dropIndex('idx_businesses_status_lat_lng');
            $table->dropIndex('idx_businesses_locality_status');
        });
    }
};
