<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->string('preferred_contact_method', 20)->nullable()->after('message');
            $table->timestamp('consent_at')->nullable()->after('preferred_contact_method');
            $table->string('contact_type', 20)->default('form')->after('source');
            $table->string('source_url', 1000)->nullable()->after('contact_type');
            $table->string('referrer_url', 1000)->nullable()->after('source_url');
            $table->string('utm_source', 100)->nullable()->after('referrer_url');
            $table->string('utm_medium', 100)->nullable()->after('utm_source');
            $table->string('utm_campaign', 150)->nullable()->after('utm_medium');
            $table->string('utm_term', 150)->nullable()->after('utm_campaign');
            $table->string('utm_content', 150)->nullable()->after('utm_term');
            $table->char('duplicate_fingerprint', 64)->nullable()->index()->after('ip_address');
            $table->foreignId('duplicate_of_id')->nullable()->after('duplicate_fingerprint')->constrained('inquiries')->nullOnDelete();
            $table->boolean('is_duplicate')->default(false)->after('duplicate_of_id');
        });
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropForeign(['duplicate_of_id']);
            $table->dropColumn(['preferred_contact_method', 'consent_at', 'contact_type', 'source_url', 'referrer_url', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'duplicate_fingerprint', 'duplicate_of_id', 'is_duplicate']);
        });
    }
};
