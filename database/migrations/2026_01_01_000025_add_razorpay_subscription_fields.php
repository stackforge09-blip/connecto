<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('billing_mode', 20)->default('manual')->after('auto_renew');
            $table->string('gateway_subscription_id', 160)->nullable()->unique()->after('billing_mode');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropUnique(['gateway_subscription_id']);
            $table->dropColumn(['billing_mode', 'gateway_subscription_id']);
        });
    }
};
