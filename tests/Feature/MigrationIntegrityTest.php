<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('all core helpconnect tables exist on mysql', function () {
    $expectedTables = [
        'roles',
        'users',
        'states',
        'cities',
        'localities',
        'categories',
        'membership_plans',
        'businesses',
        'business_category',
        'subscriptions',
        'payments',
        'products',
        'services',
        'qr_codes',
        'inquiries',
        'business_verifications',
        'moderation_cases',
        'audit_logs',
        'platform_settings',
    ];

    foreach ($expectedTables as $table) {
        expect(Schema::hasTable($table))->toBeTrue("Expected table [{$table}] to exist.");
    }
});

test('fulltext, unique, and composite indexes exist in mysql information schema', function () {
    $database = DB::getDatabaseName();

    $indexes = DB::table('information_schema.STATISTICS')
        ->select('TABLE_NAME', 'INDEX_NAME', 'INDEX_TYPE', 'NON_UNIQUE')
        ->where('TABLE_SCHEMA', $database)
        ->get()
        ->groupBy('TABLE_NAME');

    $hasIndex = function (string $table, string $indexName, ?string $type = null) use ($indexes): bool {
        return collect($indexes->get($table, []))->contains(function ($row) use ($indexName, $type) {
            if ($row->INDEX_NAME !== $indexName) {
                return false;
            }

            return $type === null || strtoupper((string) $row->INDEX_TYPE) === strtoupper($type);
        });
    };

    expect($hasIndex('categories', 'ft_categories_search', 'FULLTEXT'))->toBeTrue()
        ->and($hasIndex('businesses', 'ft_businesses_search', 'FULLTEXT'))->toBeTrue()
        ->and($hasIndex('products', 'ft_products_search', 'FULLTEXT'))->toBeTrue()
        ->and($hasIndex('services', 'ft_services_search', 'FULLTEXT'))->toBeTrue()
        ->and($hasIndex('subscriptions', 'uniq_subscriptions_active_business'))->toBeTrue()
        ->and($hasIndex('businesses', 'idx_businesses_city_cat_status'))->toBeTrue()
        ->and($hasIndex('payments', 'idx_payments_sub_status_verified'))->toBeTrue();
});

test('foreign key constraints are registered in mysql information schema', function () {
    $database = DB::getDatabaseName();

    $fkCount = DB::table('information_schema.KEY_COLUMN_USAGE')
        ->where('TABLE_SCHEMA', $database)
        ->whereNotNull('REFERENCED_TABLE_NAME')
        ->count();

    expect($fkCount)->toBeGreaterThanOrEqual(25);
});

test('every migration can be rolled back and re-run repeatedly', function () {
    // The second pass catches rollbacks that leave something behind.
    $this->artisan('migrate:refresh')->assertSuccessful();
    $this->artisan('migrate:refresh')->assertSuccessful();

    expect(Schema::hasIndex('businesses', 'idx_businesses_locality_status'))->toBeTrue();
});
